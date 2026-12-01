import json

from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile
from sqlalchemy.orm import Session

from python_api.core.config import settings
from python_api.core.db import get_db
from python_api.core.security import ok, require_roles
from python_api.models.tables import IdentitasHikvision, PesertaMagang, WajahPeserta
from python_api.services.face_embed import cosine_distance, extract_embedding, save_upload

router = APIRouter()


def tandai_perlu_sinkron(db: Session, peserta_id: int) -> None:
    """Wajah berubah di database; terminal masih menyimpan wajah lama sampai admin mengirim ulang."""
    row = db.query(IdentitasHikvision).filter(
        IdentitasHikvision.peserta_id == peserta_id,
        IdentitasHikvision.jenis_identitas == "peserta").first()
    if row and row.status_sync != "menunggu":
        row.status_sync = "menunggu"
        db.commit()


def _embs(db: Session):
    rows = db.query(WajahPeserta, PesertaMagang).join(
        PesertaMagang, WajahPeserta.peserta_id == PesertaMagang.peserta_id).filter(
        PesertaMagang.status == "aktif", PesertaMagang.verified == True).all()  # noqa: E712
    out = []
    for f, p in rows:
        try:
            emb = f.face_embedding
            if isinstance(emb, str):
                emb = json.loads(emb)
            out.append((f, p, emb))
        except Exception:
            continue
    return out


@router.post("/register")
def register_face(foto: UploadFile = File(...), is_primary: bool = Form(False),
                  db: Session = Depends(get_db), user=Depends(require_roles("peserta"))):
    p = db.query(PesertaMagang).filter(PesertaMagang.user_id == user.id).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PESERTA_NOT_FOUND", "message": "Data peserta tidak ditemukan"}})
    rel = save_upload(foto, f"faces/{p.peserta_id}_", max_mb=2)
    foto.file.seek(0)
    try:
        emb, _ = extract_embedding(foto.file.read())
    except ValueError as e:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "FACE_EXTRACT_FAILED", "message": str(e)}})
    row = db.query(WajahPeserta).filter(WajahPeserta.peserta_id == p.peserta_id).first()
    if row:
        row.foto_wajah_depan = rel
        row.face_embedding = json.dumps(emb)
    else:
        row = WajahPeserta(peserta_id=p.peserta_id, foto_wajah_depan=rel,
                           face_embedding=json.dumps(emb), embedding_model="default")
        db.add(row)
    db.commit()
    db.refresh(row)
    tandai_perlu_sinkron(db, p.peserta_id)
    return ok({"id": row.wajah_id, "embedding_size": len(emb), "foto_wajah": rel, "is_primary": True}, "Registrasi wajah berhasil")


@router.get("/list")
def list_faces(db: Session = Depends(get_db), user=Depends(require_roles("peserta"))):
    p = db.query(PesertaMagang).filter(PesertaMagang.user_id == user.id).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PESERTA_NOT_FOUND", "message": "Data peserta tidak ditemukan"}})
    rows = db.query(WajahPeserta).filter(WajahPeserta.peserta_id == p.peserta_id).all()
    return ok([{"id": r.wajah_id, "foto_wajah": r.foto_wajah_depan, "is_primary": True, "created_at": str(r.created_at)} for r in rows])


@router.delete("/{fid}")
def delete_face(fid: int, db: Session = Depends(get_db), user=Depends(require_roles("peserta"))):
    p = db.query(PesertaMagang).filter(PesertaMagang.user_id == user.id).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PESERTA_NOT_FOUND", "message": "Data peserta tidak ditemukan"}})
    r = db.query(WajahPeserta).filter(WajahPeserta.wajah_id == fid, WajahPeserta.peserta_id == p.peserta_id).first()
    if not r:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "DELETE_FAILED", "message": "Data wajah tidak ditemukan"}})
    db.delete(r)
    db.commit()
    tandai_perlu_sinkron(db, p.peserta_id)
    return ok(message="Data wajah berhasil dihapus")


@router.post("/recognize")
def recognize(foto: UploadFile = File(...), db: Session = Depends(get_db)):
    foto.file.seek(0)
    try:
        emb, _ = extract_embedding(foto.file.read())
    except ValueError as e:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "FACE_EXTRACT_FAILED", "message": str(e)}})
    best, dist = None, 1e9
    for f, p, e in _embs(db):
        d = cosine_distance(emb, e)
        if d < dist:
            best, dist = (f, p), d
    if best and dist <= settings.face_threshold:
        f, p = best
        return ok({"peserta_id": p.peserta_id, "distance": dist, "threshold": settings.face_threshold, "face_id": f.wajah_id})
    raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "FACE_NOT_RECOGNIZED", "message": "Wajah tidak dikenali"}})
