import os

from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile
from sqlalchemy.orm import Session

from python_api.core.db import get_db, get_db_tamu
from python_api.core.security import ok, require_roles, require_roles_or_sync
from python_api.models.tables import CameraAbsensi, IdentitasHikvision, Pegawai, PesertaMagang, Tamu, WajahPeserta
from python_api.services import hik_sync
from python_api.services.face_embed import save_upload
from python_api.services.identity_id import for_pegawai, for_tamu, normalize

router = APIRouter()


def _storage_abs(rel: str) -> str:
    from python_api.core.config import settings as _s
    from pathlib import Path as _P
    return str(_P(_s.storage_path) / rel)


@router.get("/hik-status")
def hik_status(db: Session = Depends(get_db), user=Depends(require_roles("admin", "pengelola"))):
    if not hik_sync.settings.hik_host:
        return ok({"configured": False, "host": "", "message": "HIK_HOST kosong di .env"})
    code, text = hik_sync.isapi_get("/ISAPI/System/deviceInfo?format=json")
    return ok({"configured": True, "host": hik_sync.settings.hik_host,
               "status": code, "device": text[:500],
               "ok": 200 <= code < 300})


@router.post("/hik-sync/peserta/{pid}")
def sync_peserta(pid: int, fd_id: str = Form("1"),
                 db: Session = Depends(get_db), user=Depends(require_roles_or_sync("admin", "pengelola"))):
    from datetime import datetime as _dt
    p = db.query(PesertaMagang).filter(PesertaMagang.peserta_id == pid).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PESERTA_NOT_FOUND", "message": "Peserta tidak ditemukan"}})
    eno = normalize(p.employee_no or p.nim or "")
    if not eno:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "NO_EMPLOYEE_NO", "message": "employee_no/nim kosong"}})
    if not eno.startswith("MG"):
        eno = "MG" + eno
    f = db.query(WajahPeserta).filter(WajahPeserta.peserta_id == pid).first()
    sumber = [c for c in dict.fromkeys([p.foto_profil, f.foto_wajah_depan if f else None]) if c]
    if not sumber:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "NO_PHOTO", "message": "Belum ada foto wajah untuk disinkron"}})
    tersedia = [rel for rel in sumber if os.path.exists(_storage_abs(rel))]
    if not tersedia:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "PHOTO_MISSING", "message": f"File foto hilang: {sumber[0]}"}})
    cam = db.query(CameraAbsensi).filter(CameraAbsensi.jenis_camera == "hikvision").first() or db.query(CameraAbsensi).first()
    camera_id = cam.camera_id if cam else 1
    hik_sync.ensure_fdlib(fd_id=fd_id)
    # Foto profil belum tentu berisi wajah (foto berdua/blur). Bila penjaga kualitas menolaknya,
    # baru coba foto wajah registrasi; wajah lama di terminal tidak tersentuh sampai ada yang layak.
    res = None
    for rel in tersedia:
        res = hik_sync.enroll_face_replace(eno, p.nama or eno, _storage_abs(rel), fd_id=fd_id, face_id=f"MG{pid}")
        res["foto_dipakai"] = rel
        if res.get("ok") or res.get("error_code") != "NO_FACE_IN_PHOTO":
            break
    if not res.get("ok"):
        ident = db.query(IdentitasHikvision).filter(
            IdentitasHikvision.employee_no == eno,
            IdentitasHikvision.jenis_identitas == "peserta").first()
        if ident is None:
            ident = IdentitasHikvision(camera_id=camera_id, employee_no=eno, jenis_identitas="peserta",
                                       peserta_id=pid, status_sync="gagal")
            db.add(ident)
        else:
            ident.camera_id = camera_id
            ident.peserta_id = pid
            ident.status_sync = "gagal"
        db.commit()
        pesan = res.get("error") or res.get("response") or "terminal menolak"
        raise HTTPException(status_code=502, detail={"success": False,
                               "error": {"code": res.get("error_code") or "HIK_SYNC_FAILED",
                                         "message": str(pesan)[:300]}, "data": res})
    ident = db.query(IdentitasHikvision).filter(
        IdentitasHikvision.employee_no == eno,
        IdentitasHikvision.jenis_identitas == "peserta").first()
    if ident is None:
        ident = IdentitasHikvision(camera_id=camera_id, employee_no=eno, jenis_identitas="peserta",
                                   peserta_id=pid, status_sync="berhasil", synced_at=_dt.now())
        db.add(ident)
    else:
        ident.camera_id = camera_id
        ident.peserta_id = pid
        ident.status_sync = "berhasil"
        ident.synced_at = _dt.now()
    db.commit()
    return ok(res, f"Wajah {eno} tersinkron ke terminal")


@router.post("/hik-sync/face-upload")
def sync_upload(employee_no: str = Form(...), name: str = Form(""),
                foto: UploadFile = File(...), fd_id: str = Form("1"), face_id: str = Form(None),
                db: Session = Depends(get_db), user=Depends(require_roles_or_sync("admin", "pengelola"))):
    eno = normalize(employee_no)
    if not eno:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "VALIDATION_FAILED", "message": "employee_no wajib"}})
    rel = save_upload(foto, "hik_sync/", max_mb=2)
    res = hik_sync.enroll_face(eno, name or eno, _storage_abs(rel), fd_id=fd_id, face_id=face_id or f"TM{eno[-6:]}")
    if not res.get("ok"):
        raise HTTPException(status_code=502, detail={"success": False, "error": {"code": "HIK_SYNC_FAILED", "message": str(res.get("response"))[:300]}, "data": res})
    ident = db.query(IdentitasHikvision).filter(
        IdentitasHikvision.employee_no == eno,
        IdentitasHikvision.jenis_identitas == "tamu").first()
    if ident:
        ident.status_sync = "berhasil" if res.get("ok") else "gagal"
        from datetime import datetime as _dt
        ident.synced_at = _dt.now()
    db.commit()
    return ok(res, f"Wajah {eno} tersinkron ke terminal")


@router.post("/hik-sync/tamu/{tid}")
def sync_tamu(tid: str, fd_id: str = Form("1"),
              db: Session = Depends(get_db), db_tamu: Session = Depends(get_db_tamu),
              user=Depends(require_roles_or_sync("admin", "pengelola"))):
    from datetime import datetime as _dt
    t = db_tamu.query(Tamu).filter(Tamu.id == tid).first()
    if not t:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "TAMU_NOT_FOUND", "message": "Tamu tidak ditemukan"}})
    eno = normalize(t.employee_no) or for_tamu(t.nik)
    if not eno.startswith("TM"):
        eno = "TM" + eno
        t.employee_no = eno
    photo_rel = t.foto
    if not photo_rel or not os.path.exists(_storage_abs(photo_rel)):
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "NO_PHOTO", "message": "Belum ada foto wajah tamu untuk disinkron"}})
    cam = db.query(CameraAbsensi).filter(CameraAbsensi.jenis_camera == "hikvision").first() or db.query(CameraAbsensi).first()
    camera_id = cam.camera_id if cam else 1
    hik_sync.ensure_fdlib(fd_id=fd_id)
    res = hik_sync.enroll_face(eno, (t.nama or eno)[:64], _storage_abs(photo_rel), fd_id=fd_id, face_id=f"TM{eno[-6:]}")
    if not res.get("ok"):
        ident = db.query(IdentitasHikvision).filter(
            IdentitasHikvision.employee_no == eno,
            IdentitasHikvision.jenis_identitas == "tamu").first()
        if ident is None:
            ident = IdentitasHikvision(camera_id=camera_id, employee_no=eno, jenis_identitas="tamu",
                                       tamu_id=tid, status_sync="gagal")
            db.add(ident)
        else:
            ident.status_sync = "gagal"
        db.commit()
        raise HTTPException(status_code=502, detail={"success": False, "error": {"code": "HIK_SYNC_FAILED", "message": str(res.get("response"))[:300]}, "data": res})
    ident = db.query(IdentitasHikvision).filter(
        IdentitasHikvision.employee_no == eno,
        IdentitasHikvision.jenis_identitas == "tamu").first()
    if ident is None:
        ident = IdentitasHikvision(camera_id=camera_id, employee_no=eno, jenis_identitas="tamu",
                                   tamu_id=tid, status_sync="berhasil", synced_at=_dt.now())
        db.add(ident)
    else:
        ident.camera_id = camera_id
        ident.tamu_id = tid
        ident.status_sync = "berhasil"
        ident.synced_at = _dt.now()
    db_tamu.commit()
    db.commit()
    return ok(res, f"Wajah {eno} tersinkron ke terminal")


@router.post("/hik-sync/pegawai/{pid}")
def sync_pegawai(pid: int, fd_id: str = Form("1"),
                 db: Session = Depends(get_db), user=Depends(require_roles_or_sync("admin", "pengelola"))):
    from datetime import datetime as _dt
    p = db.query(Pegawai).filter(Pegawai.pegawai_id == pid).first()
    if not p:
        raise HTTPException(status_code=404, detail={"success": False, "error": {"code": "PEGAWAI_NOT_FOUND", "message": "Pegawai tidak ditemukan"}})
    eno = normalize(p.employee_no) or for_pegawai(p.nip, pid)
    if not eno:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "NO_EMPLOYEE_NO", "message": "employee_no/nip kosong"}})
    if not eno.startswith("PG"):
        eno = "PG" + eno
        p.employee_no = eno
    photo_rel = p.photo_profile
    if not photo_rel or not os.path.exists(_storage_abs(photo_rel)):
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "NO_PHOTO", "message": "Belum ada foto pegawai untuk disinkron"}})
    cam = db.query(CameraAbsensi).filter(CameraAbsensi.jenis_camera == "hikvision").first() or db.query(CameraAbsensi).first()
    camera_id = cam.camera_id if cam else 1
    hik_sync.ensure_fdlib(fd_id=fd_id)
    res = hik_sync.enroll_face(eno, p.nama or eno, _storage_abs(photo_rel), fd_id=fd_id, face_id=f"PG{pid}")
    if not res.get("ok"):
        raise HTTPException(status_code=502, detail={"success": False, "error": {"code": "HIK_SYNC_FAILED", "message": str(res.get("response"))[:300]}, "data": res})
    ident = db.query(IdentitasHikvision).filter(IdentitasHikvision.employee_no == eno).first()
    if ident is None:
        ident = IdentitasHikvision(camera_id=camera_id, employee_no=eno, jenis_identitas="pegawai",
                                   pegawai_id=pid, status_sync="berhasil", synced_at=_dt.now())
        db.add(ident)
    else:
        ident.camera_id = camera_id
        ident.jenis_identitas = "pegawai"
        ident.pegawai_id = pid
        ident.status_sync = "berhasil"
        ident.synced_at = _dt.now()
    db.commit()
    return ok(res, f"Wajah {eno} tersinkron ke terminal")
