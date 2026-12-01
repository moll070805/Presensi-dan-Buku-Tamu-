from datetime import datetime, time


import os
import time as _time
import pymysql
from datetime import datetime, time

_cache = {"at": 0.0, "data": {}}

def _jam_db() -> dict:
    try:
        conn = pymysql.connect(
            host=os.environ.get("DB_HOST", "127.0.0.1"),
            port=int(os.environ.get("DB_PORT") or 3306),
            user=os.environ.get("DB_USERNAME", "root"),
            password=os.environ.get("DB_PASSWORD", ""),
            database=os.environ.get("DB_DATABASE", "db_absensi"),
            connect_timeout=2,
        )
        try:
            with conn.cursor() as cur:
                cur.execute("SELECT `key`, `value` FROM settings WHERE `key` LIKE 'absen.%' OR `key` = 'kerja.jam_pulang'")
                rows = {k: (v or "") for k, v in cur.fetchall()}
        finally:
            conn.close()
        out = {}
        for k in ("absen.masuk_awal", "absen.masuk_akhir", "absen.terlambat_akhir",
                  "absen.checkout_awal", "absen.checkout_akhir", "kerja.jam_pulang"):
            if rows.get(k, "").strip():
                out[k] = rows[k].strip()
        return out
    except Exception:
        return {}

def get_jam_absen() -> dict:
    now = _time.monotonic()
    if now - _cache["at"] > 10 or not _cache["data"]:
        _cache["data"] = _jam_db()
        _cache["at"] = now
    return _cache["data"]

def _t(db_key: str, default: str) -> time:
    jam = get_jam_absen()
    raw = jam.get(db_key) or os.environ.get(db_key.upper().replace('.', '_'), default)
    try:
        hh, mm = raw.split(":")[:2]
        return time(int(hh), int(mm))
    except Exception:
        hh, mm = default.split(":")[:2]
        return time(int(hh), int(mm))

def get_waktu():
    jam = get_jam_absen()
    def _pick(db_key, env_name, default):
        raw = jam.get(db_key)
        if not raw:
            raw = os.environ.get(env_name, default)
        try:
            hh, mm = raw.split(":")[:2]
            return time(int(hh), int(mm))
        except Exception:
            hh, mm = default.split(":")[:2]
            return time(int(hh), int(mm))
    return {
        "MASUK_AWAL": _pick("absen.masuk_awal", "ABSEN_MASUK_AWAL", "08:00"),
        "MASUK_AKHIR": _pick("absen.masuk_akhir", "ABSEN_MASUK_AKHIR", "08:15"),
        "TERLAMBAT_AKHIR": _pick("absen.terlambat_akhir", "ABSEN_TERLAMBAT_AKHIR", "12:30"),
        "CHECKOUT_AWAL": _pick("absen.checkout_awal", "ABSEN_CHECKOUT_AWAL", "12:31"),
        "CHECKOUT_AKHIR": _pick("absen.checkout_akhir", "ABSEN_CHECKOUT_AKHIR", "17:00"),
        "JAM_PULANG": _pick("kerja.jam_pulang", "ABSEN_JAM_PULANG", "16:00"),
    }


def _menit(t: time) -> int:
    return t.hour * 60 + t.minute


def fmt_durasi(menit: int) -> str:
    menit = int(menit)
    if menit <= 0:
        return "0 menit"
    j, s = divmod(menit, 60)
    if j and s:
        return f"{j} jam {s} menit"
    if j:
        return f"{j} jam"
    return f"{s} menit"


def tentukan_checkin(now: datetime) -> dict:
    w = get_waktu()
    if now.weekday() >= 5:
        return {"status": "invalid", "valid": False, "catatan": "Kantor libur pada Sabtu dan Minggu", "menit_terlambat": 0}
    t = now.time().replace(second=0, microsecond=0)
    if t < w["MASUK_AWAL"]:
        return {"status": "masuk", "valid": True, "catatan": "Check-in awal", "menit_terlambat": 0}
    if t <= w["MASUK_AKHIR"]:
        return {"status": "masuk", "valid": True, "catatan": "Tepat waktu", "menit_terlambat": 0}
    if t <= w["TERLAMBAT_AKHIR"]:
        late = _menit(t) - _menit(w["MASUK_AWAL"])
        return {"status": "terlambat", "valid": True,
                "catatan": f"Terlambat {fmt_durasi(late)}", "menit_terlambat": late}
    return {"status": "invalid", "valid": False,
            "catatan": f"Di luar rentang check-in {w['MASUK_AWAL'].strftime('%H:%M')}-{w['TERLAMBAT_AKHIR'].strftime('%H:%M')}"}


def catatan_cepat(now: datetime) -> str | None:
    w = get_waktu()
    t = now.time().replace(second=0, microsecond=0)
    early = _menit(w["JAM_PULANG"]) - _menit(t)
    if early <= 0:
        return None
    return f"Pulang cepat ({fmt_durasi(early)})"


def boleh_checkout(win_dt: datetime, now: datetime) -> dict:
    """Validasi apakah peserta boleh check-out (minimal 1 menit dari check-in)."""
    if now < win_dt:
        return {"boleh": False, "alasan": "Waktu check-out lebih awal dari check-in"}
    diff = (now - win_dt).total_seconds()
    if diff < 60:
        return {"boleh": False, "alasan": "Terlalu cepat dari waktu check-in (min. 1 menit)"}
    return {"boleh": True, "alasan": None}


def putuskan(resolved: dict, presensi_open, now: datetime, presensi_closed=None) -> dict:
    w = get_waktu()
    rtype = (resolved or {}).get("type", "unknown")
    if rtype == "unknown":
        return {"aksi": "tolak", "alasan": "identitas tidak dikenali", "status": None}
    if rtype == "pegawai":
        return {"aksi": "rekap", "alasan": None, "status": "pegawai"}
    if rtype == "tamu":
        if presensi_open is not None:
            return {"aksi": "check-out", "alasan": None, "status": "keluar"}
        return {"aksi": "check-in", "alasan": None, "status": "tamu"}
    verified = bool((resolved or {}).get("verified", False))
    status = (resolved or {}).get("status", "aktif")
    if not verified or status != "aktif":
        return {"aksi": "tolak", "alasan": "peserta tidak aktif atau belum diverifikasi", "status": None}
    t = now.time().replace(second=0, microsecond=0)
    in_checkin = t <= w["TERLAMBAT_AKHIR"]
    in_checkout = w["CHECKOUT_AWAL"] <= t <= w["CHECKOUT_AKHIR"]
    after_all = t > w["CHECKOUT_AKHIR"]
    if presensi_open is not None:
        try:
            win = presensi_open.waktu_in
            win_dt = win if isinstance(win, datetime) else datetime.fromisoformat(str(win))
        except Exception:
            win_dt = now
        chk = boleh_checkout(win_dt, now)
        if not chk["boleh"]:
            return {"aksi": "tolak", "alasan": chk["alasan"], "status": None}
        if in_checkin:
            return {"aksi": "already-checked-in", "alasan": "Sudah check-in, pakai waktu paling awal", "status": None}
        if in_checkout:
            return {"aksi": "check-out", "alasan": catatan_cepat(now), "status": "keluar"}
        if after_all:
            return {"aksi": "check-out", "alasan": None, "status": "keluar"}
        return {"aksi": "tolak", "alasan": f"Checkout mulai {w['CHECKOUT_AWAL'].strftime('%H:%M')}", "status": None}
    if presensi_closed is not None:
        if in_checkout:
            try:
                wout = presensi_closed.waktu_out
                wout_dt = wout if isinstance(wout, datetime) else datetime.fromisoformat(str(wout))
            except Exception:
                wout_dt = None
            if wout_dt is not None and now > wout_dt:
                return {"aksi": "update-out", "alasan": catatan_cepat(now), "status": "keluar"}
            return {"aksi": "already-checked-in", "alasan": "Sudah check-out, pakai waktu paling lama", "status": None}
        return {"aksi": "tolak", "alasan": "Sudah absen hari ini", "status": None}
    if in_checkin:
        ci = tentukan_checkin(now)
        if not ci["valid"]:
            return {"aksi": "tolak", "alasan": ci["catatan"], "status": None}
        return {"aksi": "check-in", "alasan": ci["catatan"], "status": ci["status"]}
    if in_checkout:
        return {"aksi": "check-in-sore", "alasan": f"Check-in sore {w['CHECKOUT_AWAL'].strftime('%H:%M')}", "status": "masuk"}
    if after_all:
        return {"aksi": "tolak", "alasan": "Belum check-in hari ini", "status": None}
    return {"aksi": "tolak", "alasan": f"Di luar jam absen {w['MASUK_AWAL'].strftime('%H:%M')}-{w['CHECKOUT_AKHIR'].strftime('%H:%M')}", "status": None}
