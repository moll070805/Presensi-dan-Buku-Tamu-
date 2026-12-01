import io
import json
import math
import uuid
from datetime import date, datetime
from pathlib import Path

import bcrypt
from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile
from sqlalchemy.orm import Session

from python_api.core.config import settings
from python_api.core.db import get_db
from python_api.core.security import get_current_user, ok, require_roles
from python_api.models.tables import PesertaMagang, User, WajahPeserta, get_binaan_ids, get_pembimbing_map, has_pembimbing_col
from python_api.services.face_embed import cosine_distance, extract_embedding, save_upload
from python_api.services.identity_id import for_peserta

router = APIRouter()
STORAGE = Path(settings.storage_path)
STORAGE.mkdir(parents=True, exist_ok=True)


def _hash_password(password: str) -> str:
    h = bcrypt.hashpw(password.encode(), bcrypt.gensalt()).decode()
    return "$2y$" + h[4:] if h.startswith("$2b$") else h


def _mask_nik(nik):
    if not nik:
        return None
    s = str(nik)
    if len(s) < 8:
        return "*" * len(s)
    return s[:4] + "*" * (len(s) - 8) + s[-4:]


def _peserta_out(p: PesertaMagang, user=None, with_nik=False, pembimbing_id=None):
    d = {
        "id": p.peserta_id, "user_id": p.user_id, "nama_lengkap": p.nama, "nama": p.nama, "nim": p.nim,
        "employee_no": p.employee_no, "tempat_lahir": p.tempat_lahir,
        "tanggal_lahir": str(p.tanggal_lahir) if p.tanggal_lahir else None,
        "alamat": p.alamat, "divisi": p.bidang_magang, "jurusan": p.program_studi, "bidang": p.bidang_magang,
        "universitas": p.nama_lembaga, "pembimbing_id": pembimbing_id,
        "feature_disabled": not has_pembimbing_col(),
        "tanggal_mulai": str(p.periode_mulai) if p.periode_mulai else None,
        "tanggal_selesai": str(p.periode_selesai) if p.periode_selesai else None,
        "foto_profil": p.foto_profil, "foto_ktp": p.foto_ktp,
        "status": p.status, "verified": bool(p.verified),
        "nik_masked": _mask_nik(p.nik),
    }
    if with_nik:
        d["nik"] = p.nik
    if user is not None:
        d["user"] = {"username": user.username, "email": user.email}
    return d


def _threshold(db: Session):
    return settings.face_threshold


def _parse_date(s, field):
    if not s:
        return None
    try:
        return date.fromisoformat(s)
    except ValueError:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": f"{field} harus format Y-m-d"}})


@router.post("/registrasi", status_code=201)
def registrasi(
    username: str = Form(...), password: str = Form(...), password_confirmation: str = Form(...),
    email: str = Form(...), nama_lengkap: str = Form(...), nim: str = Form(...),
    divisi: str = Form(...), tanggal_mulai: str = Form(...),
    tanggal_selesai: str = Form(None),
    employee_no: str = Form(None), nik: str = Form(None), tempat_lahir: str = Form(None),
    tanggal_lahir: str = Form(None), alamat: str = Form(None), jurusan: str = Form(None),
    bidang: str = Form(None), universitas: str = Form(None),
    foto: UploadFile = File(None), foto_ktp: UploadFile = File(None),
    foto_wajah_depan: UploadFile = File(None),
    foto_wajah_kiri: UploadFile = File(None),
    foto_wajah_kanan: UploadFile = File(None),
    db: Session = Depends(get_db),
):
    if len(username) < 3 or len(username) > 50:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "username 3-50 karakter"}})
    if len(password) < 6:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "password min 6"}})
    if password != password_confirmation:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "Konfirmasi password tidak cocok"}})
    if db.query(User).filter(User.username == username).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "Username sudah digunakan"}})
    if db.query(User).filter(User.email == email).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "Email sudah digunakan"}})
    if db.query(PesertaMagang).filter(PesertaMagang.nim == nim).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "NIM sudah terdaftar"}})
    if nik and (len(nik) != 16 or not nik.isdigit()):
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "NIK harus 16 digit"}})
    if nik and db.query(PesertaMagang).filter(PesertaMagang.nik == nik).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "NIK sudah terdaftar"}})

    uid = str(uuid.uuid4())
    db.add(User(id=uid, username=username, password=_hash_password(password), email=email, role="peserta", is_active=True))
    db.flush()
    mulai_pub = _parse_date(tanggal_mulai, "tanggal_mulai")
    selesai_pub = _parse_date(tanggal_selesai, "tanggal_selesai")
    if selesai_pub and mulai_pub and selesai_pub < mulai_pub:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "tanggal_selesai minimal sama dengan tanggal_mulai"}})
    peserta = PesertaMagang(
        user_id=uid, nama=nama_lengkap, nim=nim,
        employee_no=for_peserta(nim, employee_no), nik=nik or None,
        tempat_lahir=tempat_lahir or None, tanggal_lahir=_parse_date(tanggal_lahir, "tanggal_lahir"),
        alamat=alamat or None, bidang_magang=bidang or divisi, program_studi=jurusan or None,
        nama_lembaga=universitas or None, jenis_kelamin="L",
        periode_mulai=mulai_pub, periode_selesai=selesai_pub,
        status="aktif", verified=bool(foto_wajah_depan and foto_wajah_depan.filename) or bool(foto and foto.filename),
    )
    db.add(peserta)
    db.flush()
    if foto_ktp and foto_ktp.filename:
        peserta.foto_ktp = save_upload(foto_ktp, f"ktp/{peserta.peserta_id}_")
    if foto and foto.filename and not (foto_wajah_depan and foto_wajah_depan.filename):
        peserta.foto_profil = save_upload(foto, f"profile/{peserta.peserta_id}_")
    db.commit()

    face_result = None
    depan_rel = None
    wajah_depan = foto_wajah_depan if (foto_wajah_depan and foto_wajah_depan.filename) else foto
    if wajah_depan and wajah_depan.filename:
        try:
            emb, warn = extract_embedding(_read_ktp_cached(wajah_depan))
            depan_rel = save_upload(wajah_depan, f"faces/{peserta.peserta_id}_depan_")
            peserta.foto_profil = peserta.foto_profil or depan_rel

            kiri_rel = save_upload(foto_wajah_kiri, f"faces/{peserta.peserta_id}_kiri_") if foto_wajah_kiri and foto_wajah_kiri.filename else None
            kanan_rel = save_upload(foto_wajah_kanan, f"faces/{peserta.peserta_id}_kanan_") if foto_wajah_kanan and foto_wajah_kanan.filename else None

            row = WajahPeserta(peserta_id=peserta.peserta_id, foto_wajah_depan=depan_rel,
                               foto_wajah_kiri=kiri_rel, foto_wajah_kanan=kanan_rel,
                               face_embedding=json.dumps(emb), embedding_model="default")
            db.add(row)
            db.commit()
            face_result = {"id": row.wajah_id, "embedding_size": len(emb), "foto_wajah": row.foto_wajah_depan,
                           "foto_wajah_kiri": kiri_rel, "foto_wajah_kanan": kanan_rel, "is_primary": True}
            if warn:
                face_result["warning"] = warn
        except Exception as e:
            face_result = {"warning": f"Registrasi wajah gagal: {e}"}
    db.refresh(peserta)
    enroll = None
    if peserta.verified and face_result and face_result.get("id"):
        try:
            from python_api.services import hik_sync as _hs
            from python_api.models.tables import CameraAbsensi as _Cam, IdentitasHikvision as _Ident
            from datetime import datetime as _dt
            cam = db.query(_Cam).filter(_Cam.jenis_camera == "hikvision").first() or db.query(_Cam).first()
            _hs.ensure_fdlib()
            abs_path = str(STORAGE / (depan_rel or peserta.foto_profil or ""))
            r = _hs.enroll_face(peserta.employee_no or "", peserta.nama or "", abs_path, face_id=f"MG{peserta.peserta_id}")
            st = "berhasil" if r.get("ok") else "gagal"
            db.add(_Ident(camera_id=cam.camera_id if cam else 1, employee_no=(peserta.employee_no or "").upper(),
                          jenis_identitas="peserta", peserta_id=peserta.peserta_id,
                          status_sync=st, synced_at=_dt.now() if r.get("ok") else None))
            db.commit()
            enroll = {"ok": bool(r.get("ok")), "already_exists": bool(r.get("already_exists", False))}
        except Exception as e:
            enroll = {"ok": False, "error": str(e)[:200]}
    msg = ("Registrasi berhasil, langsung bisa tap absensi"
           if peserta.verified else "Registrasi berhasil, menunggu verifikasi admin")

    return ok({"peserta": _peserta_out(peserta), "face": face_result, "enroll": enroll}, msg)


def _read_ktp_cached(f: UploadFile) -> bytes:
    f.file.seek(0)
    return f.file.read()


@router.post("/admin/peserta", status_code=201)
def admin_create(
    username: str = Form(...), password: str = Form(...), email: str = Form(...),
    nama_lengkap: str = Form(...), nim: str = Form(...), divisi: str = Form(...),
    tanggal_mulai: str = Form(...), tanggal_selesai: str = Form(None),
    employee_no: str = Form(None), nik: str = Form(None),
    tempat_lahir: str = Form(None), tanggal_lahir: str = Form(None), alamat: str = Form(None),
    jurusan: str = Form(None), bidang: str = Form(None), universitas: str = Form(None),
    foto_ktp: UploadFile = File(None),
    foto_wajah_depan: UploadFile = File(None),
    foto_wajah_kiri: UploadFile = File(None),
    foto_wajah_kanan: UploadFile = File(None),
    db: Session = Depends(get_db), user: User = Depends(require_roles("admin")),
):
    if db.query(User).filter(User.username == username).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "Username sudah digunakan"}})
    if db.query(User).filter(User.email == email).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "Email sudah digunakan"}})
    if db.query(PesertaMagang).filter(PesertaMagang.nim == nim).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "NIM sudah terdaftar"}})
    uid = str(uuid.uuid4())
    db.add(User(id=uid, username=username, password=_hash_password(password), email=email, role="peserta", is_active=True))
    db.flush()
    mulai = _parse_date(tanggal_mulai, "tanggal_mulai")
    selesai = _parse_date(tanggal_selesai, "tanggal_selesai")
    if selesai and mulai and selesai < mulai:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "tanggal_selesai minimal sama dengan tanggal_mulai"}})
    peserta = PesertaMagang(user_id=uid, nama=nama_lengkap, nim=nim,
                      employee_no=for_peserta(nim, employee_no), nik=nik or None,
                      tempat_lahir=tempat_lahir or None, tanggal_lahir=_parse_date(tanggal_lahir, "tanggal_lahir"),
                      alamat=alamat or None, bidang_magang=bidang or divisi, program_studi=jurusan or None,
                      nama_lembaga=universitas or None, jenis_kelamin="L",
                      periode_mulai=mulai, periode_selesai=selesai,
                      status="aktif", verified=True)
    db.add(peserta)
    db.flush()
    if foto_ktp and foto_ktp.filename:
        peserta.foto_ktp = save_upload(foto_ktp, f"ktp/{peserta.peserta_id}_")
    db.commit()
    db.refresh(peserta)
    face_result = None
    if foto_wajah_depan and foto_wajah_depan.filename:
        try:
            emb, warn = extract_embedding(_read_ktp_cached(foto_wajah_depan))
            depan_rel = save_upload(foto_wajah_depan, f"faces/{peserta.peserta_id}_depan_")
            kiri_rel = save_upload(foto_wajah_kiri, f"faces/{peserta.peserta_id}_kiri_") if foto_wajah_kiri and foto_wajah_kiri.filename else None
            kanan_rel = save_upload(foto_wajah_kanan, f"faces/{peserta.peserta_id}_kanan_") if foto_wajah_kanan and foto_wajah_kanan.filename else None
            db.add(WajahPeserta(peserta_id=peserta.peserta_id, foto_wajah_depan=depan_rel,
                                foto_wajah_kiri=kiri_rel, foto_wajah_kanan=kanan_rel,
                                face_embedding=json.dumps(emb), embedding_model="default"))
            peserta.foto_profil = depan_rel
            db.commit()
            db.refresh(peserta)
            face_result = {"embedding_size": len(emb), "foto_wajah": depan_rel,
                           "foto_wajah_kiri": kiri_rel, "foto_wajah_kanan": kanan_rel, "is_primary": True}
            if warn:
                face_result["warning"] = warn
        except Exception as e:
            db.rollback()
            face_result = {"warning": f"Peserta tersimpan, registrasi wajah gagal: {e}"}
    db.refresh(peserta)
    return ok({"peserta": _peserta_out(peserta), "face": face_result}, "Peserta berhasil ditambahkan")


@router.get("/peserta/profile")
def profile(db: Session = Depends(get_db), user: User = Depends(require_roles("peserta"))):
    p = db.query(PesertaMagang).filter(PesertaMagang.user_id == user.id).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PROFILE_NOT_FOUND", "message": "Data peserta tidak ditemukan"}})
    pmap = get_pembimbing_map(db, [p.peserta_id])
    return ok(_peserta_out(p, user, with_nik=True, pembimbing_id=pmap.get(p.peserta_id)))


@router.get("/admin/peserta")
def list_peserta(limit: int = 10, page: int = 1, status: str = None, verified: int = None,
                 search: str = None, bidang: str = None,
                 db: Session = Depends(get_db), user: User = Depends(require_roles("admin", "pembimbing", "kabid", "pengelola"))):
    q = db.query(PesertaMagang)
    if user.role == "pembimbing":
        ids = get_binaan_ids(db, user.id)
        if ids is not None:
            q = q.filter(PesertaMagang.peserta_id.in_(ids) if ids else __import__("sqlalchemy").false())
    if status:
        q = q.filter(PesertaMagang.status == status)
    if verified is not None:
        q = q.filter(PesertaMagang.verified == bool(verified))
    if bidang:
        q = q.filter(PesertaMagang.bidang_magang == bidang)
    if search:
        like = f"%{search}%"
        q = q.filter(PesertaMagang.nama.like(like) | PesertaMagang.nim.like(like) | PesertaMagang.bidang_magang.like(like))
    total = q.count()
    rows = q.order_by(PesertaMagang.created_at.desc()).offset((page - 1) * limit).limit(limit).all()
    pmap = get_pembimbing_map(db, [r.peserta_id for r in rows])
    return {**ok([_peserta_out(r, pembimbing_id=pmap.get(r.peserta_id)) for r in rows]), "pagination": {"current_page": page, "per_page": limit, "total": total, "last_page": math.ceil(total / limit) if limit else 1}}
