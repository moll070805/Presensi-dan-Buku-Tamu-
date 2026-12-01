import json
import secrets
import uuid
from datetime import datetime
from pathlib import Path

import requests
from fastapi import APIRouter, Depends, HTTPException, Request
from sqlalchemy.orm import Session

from sqlalchemy import text

from python_api.core.config import settings
from python_api.core.db import get_db, get_db_tamu
from python_api.core.security import ok
from python_api.models.tables import CameraAbsensi, HikvisionEvent, Presensi
from python_api.services.aturan_absensi import putuskan
from python_api.services.identity import normalize_employee_no, resolve_by_employee_no

router = APIRouter()
STORAGE = Path(settings.storage_path)
STORAGE.mkdir(parents=True, exist_ok=True)
# ponytail: ambil dari settings (.env HIK_FRESH_SECONDS/HIK_MIN_GAP); restart :8001 bila diubah.


def _check_secret(given: str):
    secret = settings.hik_event_secret
    if secret and given != secret:
        raise HTTPException(status_code=401, detail={"success": False, "error": {"code": "UNAUTHORIZED", "message": "Secret tidak valid"}})


def _client_ip(request: Request) -> str:
    fwd = (request.headers.get("X-Forwarded-For") or "").split(",")[0].strip()
    if fwd:
        return fwd
    real = (request.headers.get("X-Real-IP") or "").strip()
    if real:
        return real
    try:
        return (request.client.host if request.client else "") or ""
    except Exception:
        return ""


def _flatten(d: dict, out: dict | None = None) -> dict:
    out = out if out is not None else {}
    if isinstance(d, dict):
        for k, v in d.items():
            if isinstance(v, dict):
                _flatten(v, out)
            elif isinstance(v, list) and v and isinstance(v[0], dict):
                for item in v:
                    _flatten(item, out)
            else:
                out.setdefault(k, v)
                out.setdefault(str(k).lower(), v)
    return out


def _first(d: dict, keys, default=None):
    flat = _flatten(d) if isinstance(d, dict) else {}
    for k in keys:
        if k in flat and flat[k] not in (None, ""):
            return flat[k]
    for k in keys:
        kl = k.lower()
        for dk, dv in flat.items():
            if str(dk).lower() == kl and dv not in (None, ""):
                return dv
    return default


def _parse_occurred(raw) -> datetime:
    if raw is None or raw == "":
        return datetime.now()
    s = str(raw).strip()
    dt = None
    try:
        dt = datetime.fromisoformat(s.replace("Z", "+00:00"))
    except ValueError:
        dt = None
    if dt is None:
        for fmt in ("%Y%m%dT%H%M%S%z", "%Y%m%dT%H%M%S", "%Y-%m-%dT%H%M%S%z",
                    "%Y-%m-%d %H:%M:%S", "%Y/%m/%d %H:%M:%S", "%Y%m%d%H%M%S"):
            try:
                dt = datetime.strptime(s, fmt)
                break
            except ValueError:
                continue
    if dt is None:
        try:
            dt = datetime.fromtimestamp(float(s))
        except ValueError:
            return datetime.now()
    if dt.tzinfo is not None:
        try:
            dt = dt.astimezone().replace(tzinfo=None)
        except Exception:
            dt = dt.replace(tzinfo=None)
    return dt


def _save_bytes(data: bytes, prefix: str, ext: str = ".jpg") -> str:
    rel = f"{prefix}{secrets.token_hex(5)}{ext}"
    dest = STORAGE / rel
    dest.parent.mkdir(parents=True, exist_ok=True)
    dest.write_bytes(data)
    return rel.replace("\\", "/")


def _forward_to_laravel(data: dict, snapshot_bytes: bytes | None, snapshot_name: str = "snapshot.jpg"):
    url = f"{settings.laravel_url}/camera/hik-event"
    headers = {}
    if settings.hik_event_secret:
        headers["X-Hik-Secret"] = settings.hik_event_secret
    try:
        if snapshot_bytes:
            files = {"snapshot": (snapshot_name, snapshot_bytes, "image/jpeg")}
            r = requests.post(url, data=data, files=files, headers=headers, timeout=settings.laravel_timeout)
        else:
            r = requests.post(url, data=data, headers=headers, timeout=settings.laravel_timeout)
        try:
            body = r.json()
        except ValueError:
            body = {"raw": r.text[:500]}
        return r.status_code, body
    except requests.RequestException as e:
        return 0, {"success": False, "error": {"code": "LARAVEL_UNREACHABLE", "message": str(e)}}


@router.get("/resolve")
def resolve(employee_no: str = "", db: Session = Depends(get_db), db_tamu: Session = Depends(get_db_tamu)):
    return ok(resolve_by_employee_no(db, db_tamu, employee_no))


@router.post("/hik-event")
async def tap(request: Request, db: Session = Depends(get_db), db_tamu: Session = Depends(get_db_tamu)):
    ctype = (request.headers.get("content-type") or "").lower()
    given = request.headers.get("X-Hik-Secret", "")
    body: dict = {}
    snapshot_bytes: bytes | None = None
    snapshot_name = "snapshot.jpg"

    if "application/json" in ctype:
        try:
            raw_json = await request.json()
        except ValueError:
            raise HTTPException(status_code=400, detail={"success": False, "error": {"code": "INVALID_JSON", "message": "Body JSON tidak valid"}})
        body = raw_json if isinstance(raw_json, dict) else {"_list": raw_json}
        if not given:
            given = str(body.get("secret") or "")
    else:
        try:
            form = await request.form()
        except Exception as e:  # noqa: BLE001
            cl = int(request.headers.get("content-length") or 0)
            print(f"hik-raw ip={_client_ip(request)} ctype={ctype[:60]} form-gagal={type(e).__name__} "
                  f"content-length={cl} snap=0B", flush=True)
            return ok({"type": "unknown", "action": "rejected", "forwarded": False,
                       "propose": None, "keputusan": {"aksi": "tolak", "alasan": "Body multipart terputus"}},
                      f"Body terputus: {type(e).__name__}")
        if not given:
            given = str(request.headers.get("X-Hik-Secret", "") or form.get("secret", ""))
        for k, v in form.items():
            if hasattr(v, "read"):
                try:
                    v.file.seek(0)
                    snapshot_bytes = v.file.read()
                    snapshot_name = getattr(v, "filename", "") or snapshot_name
                except Exception:
                    snapshot_bytes = None
            else:
                body[k] = v
    trusted_bypass = _client_ip(request) in settings.hik_trusted_ips
    if not trusted_bypass:
        _check_secret(given or "")
    try:
        _elog = body.get("event_log") if isinstance(body, dict) else None
        if isinstance(_elog, str) and _elog.strip().startswith("{"):
            _parsed = json.loads(_elog)
            if isinstance(_parsed, dict):
                for _k, _v in _parsed.items():
                    body.setdefault(_k, _v)
                    body.setdefault(str(_k).lower(), _v)
    except Exception:
        pass

    employee_no = normalize_employee_no(_first(body, ["employee_no", "employeeNoString", "employeeNo", "cardNo", "personId"]))
    device_id = _first(body, ["device_id", "deviceId", "deviceID", "deviceName", "ipAddress"])
    try:
        _keys = sorted(str(k) for k in (body.keys() if isinstance(body, dict) else []))[:40]
        _elog_prev = ""
        try:
            _e = body.get("event_log") if isinstance(body, dict) else None
            _elog_prev = (" " + str(_e)[:400]) if isinstance(_e, str) else ""
        except Exception:
            _elog_prev = ""
        print(f"hik-raw ip={_client_ip(request)} ctype={ctype[:60]} keys={_keys} employee_no={employee_no or '-'}{_elog_prev} snap={len(snapshot_bytes or b'')}B", flush=True)
    except Exception:
        pass
    occurred = _parse_occurred(_first(body, ["occurred_at", "occurTime", "dateTime", "eventTime", "timestamp"]))
    tujuan = _first(body, ["tujuan"])
    bertemu = _first(body, ["bertemu", "visitedPerson", "interviewee"])

    pic_url = _first(body, ["picURL", "pictureURL", "faceURL", "captureURL", "picUrl"])
    if snapshot_bytes is None and pic_url:
        try:
            rr = requests.get(str(pic_url), timeout=5)
            if rr.ok and rr.content:
                snapshot_bytes = rr.content
        except requests.RequestException:
            snapshot_bytes = None

    snap_path = None
    if snapshot_bytes:
        snap_path = _save_bytes(snapshot_bytes, f"hik/{occurred.strftime('%Y%m%d_%H%M%S')}_")

    if not employee_no:
        return ok({"type": "ignored", "action": "ignored", "forwarded": False},
                  "Heartbeat/status terminal diabaikan")

    cam0 = db.query(CameraAbsensi).filter(CameraAbsensi.device_identifier == str(device_id)).first() \
        or db.query(CameraAbsensi).filter(CameraAbsensi.jenis_camera == "hikvision").first() \
        or db.query(CameraAbsensi).first()
    camera0 = cam0.camera_id if cam0 else 1
    dev0 = str(device_id or "hik").strip().lower().replace(" ", "")
    if not dev0 or dev0 in ("null", "none", "unknown", "-"):
        dev0 = "hik"
    serial0 = f"{dev0}-{occurred.strftime('%Y%m%d%H%M')}-{employee_no or 'unknown'}"

    def _gagal(reason: str):
        try:
            ex = db.query(HikvisionEvent).filter(
                HikvisionEvent.camera_id == camera0,
                HikvisionEvent.serial_no == serial0).first()
            if ex is None:
                db.add(HikvisionEvent(
                    camera_id=camera0, serial_no=serial0, employee_no=employee_no or None,
                    occurred_at=occurred, processed_at=datetime.now(),
                    result="gagal", error_message=f"rejected: {reason}"[:250]))
            else:
                ex.occurred_at = occurred
                ex.processed_at = datetime.now()
                ex.result = "gagal"
                ex.error_message = f"rejected: {reason}"[:250]
            db.commit()
        except Exception:
            try:
                db.rollback()
            except Exception:
                pass

    try:
        delta = abs((datetime.now() - occurred).total_seconds())
    except Exception:
        delta = 0
    if delta > int(getattr(settings, "hik_fresh_seconds", 300) or 300):
        _gagal(f"Event basi {int(delta)}dtk, wajah wajib fresh")
        return ok({"type": "unknown", "action": "rejected", "forwarded": False,
                   "propose": None, "keputusan": {"aksi": "tolak", "alasan": f"Event basi {int(delta)}dtk"}},
                  "Event basi, wajah wajib fresh di depan kamera")

    if not snapshot_bytes:
        _gagal("Tanpa foto snapshot, wajah wajib ke kamera")
        return ok({"type": "unknown", "action": "rejected", "forwarded": False,
                   "propose": None, "keputusan": {"aksi": "tolak", "alasan": "Tanpa foto snapshot"}},
                  "Tanpa foto: wajah wajib ke kamera dulu")

    propose = resolve_by_employee_no(db, db_tamu, employee_no)

    open_ref = None
    closed_ref = None
    if propose.get("type") == "peserta" and propose.get("id") is not None:
        try:
            day_start = occurred.replace(hour=0, minute=0, second=0, microsecond=0)
            day_end = occurred.replace(hour=23, minute=59, second=59)
            open_ref = db.query(Presensi).filter(
                Presensi.peserta_id == propose["id"],
                Presensi.waktu_out.is_(None),
                Presensi.waktu_in >= day_start,
                Presensi.waktu_in <= day_end,
            ).order_by(Presensi.waktu_in.desc()).first()
            if open_ref is None:
                closed_ref = db.query(Presensi).filter(
                    Presensi.peserta_id == propose["id"],
                    Presensi.waktu_in >= occurred.replace(hour=0, minute=0, second=0, microsecond=0),
                    Presensi.waktu_in <= occurred.replace(hour=23, minute=59, second=59),
                    Presensi.waktu_out.is_not(None),
                ).order_by(Presensi.waktu_out.desc()).first()
        except Exception:
            open_ref = None
            closed_ref = None
    elif propose.get("type") == "tamu" and propose.get("id") is not None:
        try:
            row = db_tamu.execute(
                text("SELECT id FROM kunjungan WHERE tamu_id = :tid AND waktu_out IS NULL ORDER BY waktu_in DESC LIMIT 1"),
                {"tid": propose["id"]},
            ).first()
            open_ref = True if row else None
        except Exception:
            try:
                db_tamu.rollback()
            except Exception:
                pass
            open_ref = None

    keputusan = putuskan(propose, open_ref, occurred, closed_ref)

    cam = db.query(CameraAbsensi).filter(CameraAbsensi.device_identifier == str(device_id)).first() \
        or db.query(CameraAbsensi).filter(CameraAbsensi.jenis_camera == "hikvision").first() \
        or db.query(CameraAbsensi).first()
    camera_id = cam.camera_id if cam else 1
    dev_norm = str(device_id or "hik").strip().lower().replace(" ", "")
    if not dev_norm or dev_norm in ("null", "none", "unknown", "-"):
        dev_norm = "hik"
    minute_key = occurred.strftime("%Y%m%d%H%M")
    gap = int(getattr(settings, "hik_min_gap", 30) or 30)
    recent = None
    try:
        from datetime import timedelta
        recent = db.query(HikvisionEvent).filter(
            HikvisionEvent.employee_no == employee_no,
            HikvisionEvent.occurred_at >= occurred - timedelta(seconds=gap),
        ).order_by(HikvisionEvent.occurred_at.desc()).first()
    except Exception:
        recent = None
    if recent is not None:
        try:
            ro = recent.occurred_at
            if getattr(ro, "tzinfo", None) is not None:
                ro = ro.replace(tzinfo=None)
            secs = abs((occurred - ro).total_seconds())
        except Exception:
            secs = 0
        was_failed = recent.result == "gagal"
        if secs < gap and not was_failed:
            return ok({"type": propose["type"], "action": "duplicate",
                       "presensi_id": None, "kunjungan_id": None,
                       "propose": propose, "keputusan": keputusan, "forwarded": False, "duplicate_of": recent.event_id},
                      f"Tap ganda {int(secs)}dtk, pakai baris pertama")
    serial = f"{dev_norm}-{minute_key}-{employee_no or 'unknown'}"
    dup = db.query(HikvisionEvent).filter(
        HikvisionEvent.camera_id == camera_id,
        HikvisionEvent.serial_no == serial,
    ).first()
    retry_of = None
    if dup is not None and dup.result != "gagal":
        return ok({"type": propose["type"], "action": "duplicate",
                   "presensi_id": None, "kunjungan_id": None,
                   "propose": propose, "keputusan": keputusan, "forwarded": False, "duplicate_of": dup.event_id},
                  "Event duplikat, tidak diteruskan ulang")
    if dup is not None:
        retry_of = dup.event_id

    fwd = {"employee_no": employee_no,
           "device_id": str(device_id) if device_id else "",
           "occurred_at": occurred.isoformat(sep=" "),
           "serial": serial,
           "pre_decided": "1",
           "keputusan_aksi": keputusan.get("aksi", ""),
           "keputusan_status": keputusan.get("status") or "",
           "keputusan_alasan": keputusan.get("alasan") or ""}
    if tujuan:
        fwd["tujuan"] = str(tujuan)
    if bertemu:
        fwd["bertemu"] = str(bertemu)

    status, laravel_body = _forward_to_laravel(fwd, snapshot_bytes, snapshot_name)
    forwarded = status != 0 and 200 <= status < 300
    laravel_data = laravel_body.get("data", {}) if isinstance(laravel_body, dict) else {}
    laravel_action = laravel_data.get("action", "?")

    if not forwarded:
        audit_result = "gagal"
        audit_err = f"forward-failed:{status}"
    elif laravel_action in ("rejected", "duplicate"):
        audit_result = "gagal"
        audit_err = (keputusan.get("alasan") or laravel_action or "ditolak")[:250]
    elif laravel_action in ("already-checked-in", "update-out") or laravel_data.get("type") == "peserta":
        audit_result = "presensi"
        audit_err = None
    elif laravel_data.get("type") == "tamu":
        audit_result = "tamu"
        audit_err = None
    elif laravel_data.get("type") == "pegawai" or keputusan.get("aksi") == "rekap":
        audit_result = "pegawai"
        audit_err = None
    else:
        audit_result = "tidak_dikenal"
        audit_err = (keputusan.get("alasan") or "unknown")[:250]

    if not forwarded:
        err_final = f"forward-failed:{status}"
        if trusted_bypass:
            err_final = f"bypass-ip; {err_final}"[:250]
        try:
            if dup is not None and retry_of is not None:
                dup.occurred_at = occurred
                dup.processed_at = datetime.now()
                dup.result = "gagal"
                dup.error_message = err_final
            else:
                db.add(HikvisionEvent(
                    camera_id=camera_id, serial_no=serial, employee_no=employee_no or None,
                    peserta_id=propose.get("id") if propose.get("type") == "peserta" else None,
                    tamu_id=propose.get("id") if propose.get("type") == "tamu" else None,
                    pegawai_id=propose.get("id") if propose.get("type") == "pegawai" else None,
                    occurred_at=occurred, processed_at=datetime.now(),
                    result="gagal", error_message=err_final))
            db.commit()
        except Exception:
            try:
                db.rollback()
            except Exception:
                pass

    try:
        print(f"hik-event {employee_no} dev={dev_norm} delta={int(delta)}s snap={len(snapshot_bytes or b'')}B "
              f"aksi={keputusan.get('aksi')} laravel={laravel_action} forwarded={forwarded} result={audit_result}",
              flush=True)
    except Exception:
        pass

    if not forwarded:
        raise HTTPException(status_code=502, detail={"success": False,
            "error": {"code": "FORWARD_FAILED", "message": f"Laravel {status}: {str(laravel_body)[:300]}"},
            "data": {"propose": propose, "keputusan": keputusan}})

    return ok({"type": laravel_data.get("type", propose["type"]),
               "action": laravel_action,
               "presensi_id": laravel_data.get("presensi_id"),
               "kunjungan_id": laravel_data.get("kunjungan_id"),
               "propose": propose, "keputusan": keputusan, "forwarded": True,
               "retry_of": retry_of,
               "trusted_bypass": trusted_bypass,
               "laravel_status": status}, "Event Hikvision diproses")
