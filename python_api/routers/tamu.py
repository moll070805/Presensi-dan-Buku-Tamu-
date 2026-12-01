import json
import math
import uuid

from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile
from sqlalchemy.orm import Session

from python_api.core.db import get_db_tamu
from python_api.core.security import ok
from python_api.models.tables import Tamu, TamuFaceData
from python_api.services.face_embed import extract_embedding, save_upload
from python_api.services.identity_id import for_tamu

router = APIRouter()


def _tamu_out(t: Tamu):
    return {
        "id": t.id, "nama": t.nama, "nik": t.nik, "alamat": t.alamat,
        "instansi": t.instansi, "no_telp": t.no_telp, "email": t.email,
        "foto": t.foto, "foto_wajah_kiri": t.foto_wajah_kiri,
        "foto_wajah_kanan": t.foto_wajah_kanan, "employee_no": t.employee_no,
    }


def _face_out(r):
    return {"id": r.id, "foto_wajah": r.foto_wajah,
            "foto_wajah_kiri": r.foto_wajah_kiri, "foto_wajah_kanan": r.foto_wajah_kanan,
            "is_primary": bool(r.is_primary), "created_at": str(r.created_at)}


def _gen_employee_no(nik: str | None) -> str:
    return for_tamu(nik)


@router.post("/tamu", status_code=201)
def create_tamu(
    nama: str = Form(...), no_telp: str = Form(...),
    nik: str = Form(None), alamat: str = Form(None), employee_no: str = Form(None),
    instansi: str = Form(None), email: str = Form(None),
    foto: UploadFile = File(None),
    foto_wajah_depan: UploadFile = File(None),
    foto_wajah_kiri: UploadFile = File(None),
    foto_wajah_kanan: UploadFile = File(None),
    db_tamu: Session = Depends(get_db_tamu),
):
    nama = (nama or "").strip()
    no_telp = (no_telp or "").strip()
    if len(nama) < 3 or len(nama) > 100:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "nama 3-100 karakter"}})
    if len(no_telp) < 10 or len(no_telp) > 20:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "no_telp 10-20 digit"}})
    eno = for_tamu(nik, employee_no) if employee_no else _gen_employee_no(nik)
    if db_tamu.query(Tamu).filter(Tamu.employee_no == eno).first():
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "employee_no sudah digunakan"}})
    tid = str(uuid.uuid4())
    t = Tamu(id=tid, nama=nama, nik=(nik or None), alamat=(alamat or None),
             instansi=(instansi or None), no_telp=no_telp, email=(email or None), employee_no=eno)
    db_tamu.add(t)
    depan = foto_wajah_depan if getattr(foto_wajah_depan, "filename", "") else foto
    if depan is not None and getattr(depan, "filename", ""):
        t.foto = save_upload(depan, f"tamu/{tid}_depan_", max_mb=2)
    if foto_wajah_kiri is not None and getattr(foto_wajah_kiri, "filename", ""):
        t.foto_wajah_kiri = save_upload(foto_wajah_kiri, f"tamu/{tid}_kiri_", max_mb=2)
    if foto_wajah_kanan is not None and getattr(foto_wajah_kanan, "filename", ""):
        t.foto_wajah_kanan = save_upload(foto_wajah_kanan, f"tamu/{tid}_kanan_", max_mb=2)
    db_tamu.commit()
    db_tamu.refresh(t)
    return ok(_tamu_out(t), "Data tamu berhasil ditambahkan")


@router.get("/tamu")
def list_tamu(limit: int = 10, page: int = 1, search: str = None, db_tamu: Session = Depends(get_db_tamu)):
    q = db_tamu.query(Tamu)
    if search:
        like = f"%{search}%"
        q = q.filter(Tamu.nama.like(like) | Tamu.no_telp.like(like) | Tamu.instansi.like(like))
    total = q.count()
    rows = q.order_by(Tamu.created_at.desc()).offset((page - 1) * limit).limit(limit).all()
    return {**ok([_tamu_out(r) for r in rows]), "pagination": {"current_page": page, "per_page": limit, "total": total, "last_page": math.ceil(total / limit) if limit else 1}}


@router.get("/tamu/{tid}")
def get_tamu(tid: str, db_tamu: Session = Depends(get_db_tamu)):
    t = db_tamu.query(Tamu).filter(Tamu.id == tid).first()
    if not t:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "TAMU_NOT_FOUND", "message": "Data tamu tidak ditemukan"}})
    return ok(_tamu_out(t))


@router.post("/tamu/{tid}/face", status_code=201)
def register_tamu_face(tid: str, foto: UploadFile = File(None),
                       foto_wajah_depan: UploadFile = File(None),
                       foto_wajah_kiri: UploadFile = File(None),
                       foto_wajah_kanan: UploadFile = File(None),
                       is_primary: bool = Form(True), db_tamu: Session = Depends(get_db_tamu)):
    t = db_tamu.query(Tamu).filter(Tamu.id == tid).first()
    if not t:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "TAMU_NOT_FOUND", "message": "Data tamu tidak ditemukan"}})
    depan = foto_wajah_depan if getattr(foto_wajah_depan, "filename", "") else foto
    if not getattr(depan, "filename", ""):
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "Foto depan wajib diisi"}})
    rel = save_upload(depan, f"tamu_faces/{tid}_depan_", max_mb=2)
    depan.file.seek(0)
    try:
        emb, warn = extract_embedding(depan.file.read())
    except ValueError as e:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "FACE_EXTRACT_FAILED", "message": str(e)}})
    kiri_rel = save_upload(foto_wajah_kiri, f"tamu_faces/{tid}_kiri_", max_mb=2) if getattr(foto_wajah_kiri, "filename", "") else None
    kanan_rel = save_upload(foto_wajah_kanan, f"tamu_faces/{tid}_kanan_", max_mb=2) if getattr(foto_wajah_kanan, "filename", "") else None
    row = TamuFaceData(id=str(uuid.uuid4()), tamu_id=tid, embedding=json.dumps(emb),
                       foto_wajah=rel, foto_wajah_kiri=kiri_rel, foto_wajah_kanan=kanan_rel,
                       is_primary=bool(is_primary))
    db_tamu.add(row)
    if is_primary:
        db_tamu.query(TamuFaceData).filter(TamuFaceData.tamu_id == tid, TamuFaceData.id != row.id).update({"is_primary": False})
    t.foto = rel
    if kiri_rel:
        t.foto_wajah_kiri = kiri_rel
    if kanan_rel:
        t.foto_wajah_kanan = kanan_rel
    db_tamu.commit()
    out = {"id": row.id, "embedding_size": len(emb), "foto_wajah": rel,
           "foto_wajah_kiri": kiri_rel, "foto_wajah_kanan": kanan_rel, "is_primary": row.is_primary}
    if warn:
        out["warning"] = warn
    return ok(out, "Wajah tamu berhasil didaftarkan")


@router.get("/tamu/{tid}/faces")
def list_tamu_faces(tid: str, db_tamu: Session = Depends(get_db_tamu)):
    t = db_tamu.query(Tamu).filter(Tamu.id == tid).first()
    if not t:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "TAMU_NOT_FOUND", "message": "Data tamu tidak ditemukan"}})
    rows = db_tamu.query(TamuFaceData).filter(TamuFaceData.tamu_id == tid).order_by(TamuFaceData.is_primary.desc()).all()
    return ok([_face_out(r) for r in rows])
