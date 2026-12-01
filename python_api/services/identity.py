import json

from sqlalchemy.orm import Session

from python_api.core.config import settings
from python_api.models.tables import Pegawai, PesertaMagang, Tamu, TamuFaceData, WajahPeserta
from python_api.services.face_embed import cosine_distance, extract_embedding
from python_api.services.identity_id import normalize as normalize_employee_no
from python_api.services.identity_id import prefix_of


def resolve_by_employee_no(db: Session, db_tamu: Session, employee_no: str) -> dict:
    no = normalize_employee_no(employee_no)
    if not no:
        return {"type": "unknown", "id": None, "employee_no": ""}
    prefix = prefix_of(no)
    if prefix == "TM":
        tamu = None
        if db_tamu is not None:
            try:
                tamu = db_tamu.query(Tamu).filter(Tamu.employee_no == no).first()
            except Exception:
                db_tamu.rollback()
                tamu = None
        if tamu is not None:
            return {"type": "tamu", "id": tamu.id, "employee_no": no, "nama": getattr(tamu, "nama", None)}
        return {"type": "unknown", "id": None, "employee_no": no}
    if prefix == "PG":
        pegawai = None
        if db is not None:
            try:
                pegawai = db.query(Pegawai).filter(Pegawai.employee_no == no).first()
            except Exception:
                pegawai = None
        if pegawai is not None:
            return {"type": "pegawai", "id": pegawai.pegawai_id, "employee_no": no, "nama": getattr(pegawai, "nama", None)}
        return {"type": "unknown", "id": None, "employee_no": no}
    peserta = db.query(PesertaMagang).filter(PesertaMagang.employee_no == no).first() if db is not None else None
    if peserta is not None:
        return {
            "type": "peserta",
            "id": peserta.peserta_id,
            "employee_no": no,
            "nama": getattr(peserta, "nama", None),
            "verified": bool(getattr(peserta, "verified", False)),
            "status": getattr(peserta, "status", None),
        }
    tamu = None
    if db_tamu is not None:
        try:
            tamu = db_tamu.query(Tamu).filter(Tamu.employee_no == no).first()
        except Exception:
            db_tamu.rollback()
            tamu = None
    if tamu is not None:
        return {"type": "tamu", "id": tamu.id, "employee_no": no, "nama": getattr(tamu, "nama", None)}
    if prefix is None:
        peserta = db.query(PesertaMagang).filter(PesertaMagang.employee_no == "MG" + no).first() if db is not None else None
        if peserta is not None:
            return {"type": "peserta", "id": peserta.peserta_id, "employee_no": "MG" + no,
                    "nama": getattr(peserta, "nama", None), "verified": bool(getattr(peserta, "verified", False)),
                    "status": getattr(peserta, "status", None)}
        if db_tamu is not None:
            try:
                tamu = db_tamu.query(Tamu).filter(Tamu.employee_no == "TM" + no).first()
            except Exception:
                db_tamu.rollback()
                tamu = None
            if tamu is not None:
                return {"type": "tamu", "id": tamu.id, "employee_no": "TM" + no, "nama": getattr(tamu, "nama", None)}
        if db is not None:
            try:
                pegawai = db.query(Pegawai).filter(Pegawai.employee_no == "PG" + no).first()
            except Exception:
                pegawai = None
            if pegawai is not None:
                return {"type": "pegawai", "id": pegawai.pegawai_id, "employee_no": "PG" + no,
                        "nama": getattr(pegawai, "nama", None)}
    return {"type": "unknown", "id": None, "employee_no": no}


def _all_embeddings(db: Session, db_tamu: Session):
    out = []
    if db is not None:
        rows = (
            db.query(WajahPeserta, PesertaMagang)
            .join(PesertaMagang, WajahPeserta.peserta_id == PesertaMagang.peserta_id)
            .filter(PesertaMagang.status == "aktif", PesertaMagang.verified == True)  # noqa: E712
            .all()
        )
        for f, p in rows:
            try:
                emb = f.face_embedding
                if isinstance(emb, str):
                    emb = json.loads(emb)
                out.append(("peserta", p.peserta_id, emb))
            except Exception:
                continue
    if db_tamu is not None:
        try:
            trows = db_tamu.query(TamuFaceData).all()
        except Exception:
            trows = []
        for f in trows:
            try:
                out.append(("tamu", f.tamu_id, json.loads(f.embedding)))
            except Exception:
                continue
    return out


def identify_by_embedding(db: Session, db_tamu: Session, embedding, threshold: float = None) -> dict:
    limit = float(threshold if threshold is not None else settings.face_threshold)
    best = {"type": "unknown", "id": None, "distance": None}
    best_dist = float("inf")
    for kind, rid, emb in _all_embeddings(db, db_tamu):
        try:
            d = cosine_distance(embedding, emb)
        except Exception:
            continue
        if d < best_dist:
            best_dist = d
            best = {"type": kind, "id": rid, "distance": float(d)}
    if best["id"] is not None and best_dist <= limit:
        best["threshold"] = limit
        return best
    if best["id"] is None:
        return {"type": "unknown", "id": None, "distance": None, "threshold": limit}
    return {"type": "unknown", "id": None, "distance": float(best_dist), "threshold": limit}


def identify_by_image(db: Session, db_tamu: Session, img_bytes: bytes) -> dict:
    emb, _warn = extract_embedding(img_bytes)
    return identify_by_embedding(db, db_tamu, emb)
