import json
import math
import os
import uuid
from datetime import datetime

from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile
from sqlalchemy.orm import Session

from python_api.core.config import settings
from python_api.core.db import get_db
from python_api.core.security import ok, require_roles
from python_api.models.tables import PesertaMagang, Presensi, WajahPeserta
from python_api.services.aturan_absensi import get_waktu
from python_api.services.face_embed import cosine_distance, extract_embedding, save_upload

router = APIRouter()


def _now():
    return datetime.now()


def _today_bounds():
    n = _now()
    return n.replace(hour=0, minute=0, second=0, microsecond=0), n.replace(hour=23, minute=59, second=59, microsecond=999999)


def recognize_peserta(db: Session, img: bytes):
    emb, _ = extract_embedding(img)
    best, dist = None, 1e9
    rows = db.query(WajahPeserta, PesertaMagang).join(
        PesertaMagang, WajahPeserta.peserta_id == PesertaMagang.peserta_id).filter(
        PesertaMagang.status == "aktif", PesertaMagang.verified == True).all()  # noqa: E712
    for f, p in rows:
        try:
            e = f.face_embedding
            if isinstance(e, str):
                e = json.loads(e)
        except Exception:
            continue
        d = cosine_distance(emb, e)
        if d < dist:
            best, dist = (f, p), d
    if best and dist <= settings.face_threshold:
        return best[1], dist, best[0].wajah_id
    return None, dist if best else None, None


@router.post("/masuk")
def masuk(foto: UploadFile = File(...), db: Session = Depends(get_db), user=Depends(require_roles("peserta"))):
    foto.file.seek(0)
    try:
        peserta, dist, _ = recognize_peserta(db, foto.file.read())
    except ValueError as e:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "FACE_EXTRACT_FAILED", "message": str(e)}})
    if not peserta:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "FACE_NOT_RECOGNIZED", "message": "Wajah tidak dikenali"}})
    lo, hi = _today_bounds()
    open_today = db.query(Presensi).filter(Presensi.peserta_id == peserta.peserta_id, Presensi.waktu_in >= lo,
                                           Presensi.waktu_in <= hi, Presensi.waktu_out.is_(None)).first()
    if open_today:
        raise HTTPException(status_code=409, detail={"success": False, "error": {"code": "ALREADY_CHECKIN", "message": "Anda sudah melakukan presensi masuk hari ini"}})
    closed_today = db.query(Presensi).filter(Presensi.peserta_id == peserta.peserta_id, Presensi.waktu_in >= lo,
                                             Presensi.waktu_in <= hi, Presensi.waktu_out.is_not(None)).first()
    if closed_today:
        raise HTTPException(status_code=409, detail={"success": False, "error": {"code": "ALREADY_ABSEN", "message": "Anda sudah absen hari ini"}})
    rel = save_upload(foto, f"presensi/in/{peserta.peserta_id}_", max_mb=2)

    now = _now()
    w = get_waktu()
    masuk_akhir = now.replace(hour=w["MASUK_AKHIR"].hour, minute=w["MASUK_AKHIR"].minute, second=0, microsecond=0)
    terlambat_akhir = now.replace(hour=w["TERLAMBAT_AKHIR"].hour, minute=w["TERLAMBAT_AKHIR"].minute, second=0, microsecond=0)

    def _fmt(m):
        m = int(m)
        if m <= 0:
            return "0 menit"
        j, s = divmod(m, 60)
        if j and s:
            return f"{j} jam {s} menit"
        return f"{j} jam" if j else f"{s} menit"

    if now <= masuk_akhir:
        status, note = "masuk", ("Check-in awal" if now < now.replace(hour=w["MASUK_AWAL"].hour, minute=w["MASUK_AWAL"].minute, second=0, microsecond=0) else None)
    elif now <= terlambat_akhir:
        late = int((now - masuk_akhir).total_seconds() // 60)
        status, note = "terlambat", f"Terlambat {_fmt(late)}"
    else:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "OUT_OF_RANGE", "message": f"Di luar rentang check-in {w['MASUK_AWAL'].strftime('%H:%M')}-{w['TERLAMBAT_AKHIR'].strftime('%H:%M')}"}})
    row = Presensi(id=str(uuid.uuid4()), peserta_id=peserta.peserta_id, waktu_in=now, foto_in=rel,
                   status=status, catatan=note)
    db.add(row)
    db.commit()
    db.refresh(row)
    return ok({"presensi": {"id": row.id, "status": row.status, "waktu_in": str(row.waktu_in)},
               "peserta": {"id": peserta.peserta_id, "nama_lengkap": peserta.nama},
               "face_match": {"distance": dist}}, "Presensi masuk berhasil")


@router.post("/keluar")
def keluar(presensi_id: str = Form(...), foto: UploadFile = File(...),
           db: Session = Depends(get_db), user=Depends(require_roles("peserta"))):
    row = db.query(Presensi).filter(Presensi.id == presensi_id).first()
    if not row:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "NOT_FOUND", "message": "Presensi tidak ditemukan"}})
    if row.waktu_out:
        raise HTTPException(status_code=409, detail={"success": False, "error": {"code": "ALREADY_CHECKOUT", "message": "Anda sudah melakukan presensi keluar"}})
    foto.file.seek(0)
    try:
        peserta, _, _ = recognize_peserta(db, foto.file.read())
    except ValueError as e:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "FACE_EXTRACT_FAILED", "message": str(e)}})
    if not peserta or peserta.peserta_id != row.peserta_id:
        raise HTTPException(status_code=403, detail={"success": False, "error": {"code": "FACE_MISMATCH", "message": "Wajah tidak cocok dengan presensi"}})
    rel = save_upload(foto, f"presensi/out/{row.peserta_id}_", max_mb=2)
    now = _now()
    w = get_waktu()
    if now < now.replace(hour=w["CHECKOUT_AWAL"].hour, minute=w["CHECKOUT_AWAL"].minute, second=0, microsecond=0):
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "TOO_EARLY", "message": f"Checkout mulai {w['CHECKOUT_AWAL'].strftime('%H:%M')}"}})
    akhir = now.replace(hour=w["JAM_PULANG"].hour, minute=w["JAM_PULANG"].minute, second=0, microsecond=0)
    early = int((akhir - now).total_seconds() // 60)
    note = None
    if early > 0:
        j, s = divmod(early, 60)
        note = f"Pulang cepat ({f'{j} jam {s} menit' if j and s else (f'{j} jam' if j else f'{s} menit')})"
    dur = int((now - row.waktu_in).total_seconds() // 60)
    row.waktu_out = now
    row.foto_out = rel
    row.status = "keluar"
    row.catatan = note
    db.commit()
    return ok({"presensi": {"id": row.id, "waktu_out": str(now)},
               "durasi": {"menit": dur, "jam": dur // 60, "format": f"{dur // 60} jam {dur % 60} menit"}}, "Presensi keluar berhasil")


@router.get("/riwayat")
def riwayat(limit: int = 10, page: int = 1, db: Session = Depends(get_db), user=Depends(require_roles("peserta"))):
    p = db.query(PesertaMagang).filter(PesertaMagang.user_id == user.id).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PESERTA_NOT_FOUND", "message": "Data peserta tidak ditemukan"}})
    q = db.query(Presensi).filter(Presensi.peserta_id == p.peserta_id).order_by(Presensi.waktu_in.desc())
    total = q.count()
    rows = q.offset((page - 1) * limit).limit(limit).all()
    data = [{"id": r.id, "waktu_in": str(r.waktu_in), "waktu_out": str(r.waktu_out) if r.waktu_out else None,
             "status": r.status, "catatan": r.catatan} for r in rows]
    return {**ok(data), "pagination": {"current_page": page, "per_page": limit, "total": total, "last_page": math.ceil(total / limit) if limit else 1}}


@router.get("/today")
def today(db: Session = Depends(get_db), user=Depends(require_roles("peserta"))):
    p = db.query(PesertaMagang).filter(PesertaMagang.user_id == user.id).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PESERTA_NOT_FOUND", "message": "Data peserta tidak ditemukan"}})
    lo, hi = _today_bounds()
    rows = db.query(Presensi).filter(Presensi.peserta_id == p.peserta_id, Presensi.waktu_in >= lo, Presensi.waktu_in <= hi).order_by(Presensi.waktu_in.asc()).all()
    return ok([{"id": r.id, "waktu_in": str(r.waktu_in), "waktu_out": str(r.waktu_out) if r.waktu_out else None, "status": r.status} for r in rows])
