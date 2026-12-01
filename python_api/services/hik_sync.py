import json
import mimetypes
import os

import requests
from requests.auth import HTTPDigestAuth

from python_api.core.config import settings


def _base() -> str:
    host = (settings.hik_host or "").strip().rstrip("/")
    if not host:
        raise RuntimeError("HIK_HOST kosong. Isi IP/host terminal DS-K1TA70MI-T di .env.")
    if not host.startswith("http"):
        host = f"http://{host}"
    return host


def _auth():
    return HTTPDigestAuth(settings.hik_user or "admin", settings.hik_pass or "")


def isapi_get(path: str, timeout: int | None = None):
    try:
        r = requests.get(_base() + path, auth=_auth(), timeout=timeout or settings.hik_timeout)
    except (requests.RequestException, RuntimeError) as e:
        return 0, str(e)
    return r.status_code, r.text[:2000]


def ensure_fdlib(fd_id: str = "1", name: str = "Peserta") -> tuple:
    code, text = isapi_get("/ISAPI/Intelligent/FDLib?format=json")
    if code == 200 and '"FDID"' in text and f'"{fd_id}"' in text:
        return code, "exists"
    try:
        url = _base() + "/ISAPI/Intelligent/FDLib?format=json"
    except RuntimeError as e:
        return 0, str(e)
    body = {"faceLibType": "blackFD", "FDID": fd_id, "name": name, "thresholdValue": 75}
    try:
        r = requests.post(url, json=body, auth=_auth(), timeout=settings.hik_timeout)
        return r.status_code, r.text[:1000]
    except requests.RequestException as e:
        return 0, str(e)


def _ensure_user(employee_no: str, name: str) -> None:
    body = {"UserInfo": {"employeeNo": employee_no[:32], "name": (name or employee_no)[:64],
                         "userType": "normal",
                         "Valid": {"enable": True, "beginTime": "2024-01-01T00:00:00",
                                   "endTime": "2030-12-31T23:59:59", "timeType": "local"},
                         "doorRight": "1", "RightPlan": [{"doorNo": 1, "planTemplateNo": "1"}]}}
    try:
        requests.post(_base() + "/ISAPI/AccessControl/UserInfo/Record?format=json",
                      json=body, auth=_auth(), timeout=settings.hik_timeout)
    except (requests.RequestException, RuntimeError):
        pass


def _load_image_bytes(image_path: str) -> tuple:
    with open(image_path, "rb") as f:
        raw = f.read()
    if len(raw) <= 200 * 1024:
        return raw, mimetypes.guess_type(image_path)[0] or "image/jpeg"
    try:
        import cv2
        import numpy as np
    except ImportError:
        raise ValueError("Foto lebih dari 200KB untuk enroll ISAPI terminal (kompres manual dulu)")
    img = cv2.imdecode(np.frombuffer(raw, np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        raise ValueError("Foto tidak terbaca sebagai gambar")
    h, w = img.shape[:2]
    scale = min(1.0, 800 / max(h, w))
    if scale < 1.0:
        img = cv2.resize(img, (int(w * scale), int(h * scale)))
    for quality in (85, 70, 55):
        ok_enc, buf = cv2.imencode(".jpg", img, [cv2.IMWRITE_JPEG_QUALITY, quality])
        if not ok_enc:
            continue
        data = bytes(buf)
        if len(data) <= 200 * 1024:
            return data, "image/jpeg"
    raise ValueError("Foto tetap di atas 200KB setelah dikompres (kecilkan resolusi dulu)")


def enroll_face(employee_no: str, name: str, image_path: str, fd_id: str = "1", face_id: str = "1") -> dict:
    if not os.path.exists(image_path):
        raise FileNotFoundError(f"Foto tidak ditemukan: {image_path}")
    try:
        img_bytes, mime = _load_image_bytes(image_path)
    except (OSError, ValueError) as e:
        return {"ok": False, "status": 0, "response": {"error": str(e)}, "employee_no": employee_no}
    _ensure_user(employee_no, name)
    rec = {"FDID": fd_id, "faceLibType": "blackFD", "FPID": employee_no[:32],
           "faceID": face_id, "name": (name or employee_no)[:64], "employeeNo": employee_no[:32]}
    files = {"FaceDataRecord": ("record.json", json.dumps(rec), "application/json"),
             "FaceImage": ("face.jpg", img_bytes, mime)}
    try:
        url = _base() + "/ISAPI/Intelligent/FDLib/FaceDataRecord?format=json"
    except RuntimeError as e:
        return {"ok": False, "status": 0, "response": {"error": str(e)}, "employee_no": employee_no}
    try:
        r = requests.post(url, files=files, auth=_auth(), timeout=settings.hik_timeout + 10)
        try:
            data = r.json()
        except ValueError:
            data = {"raw": r.text[:1000]}
        ok = r.status_code < 300 and str(data.get("statusCode", "1")) == "1"
        if not ok and data.get("subStatusCode") == "deviceUserAlreadyExistFace":
            data["alreadyExists"] = True
            return {"ok": True, "status": r.status_code, "response": data,
                    "employee_no": employee_no, "already_exists": True}
        return {"ok": ok, "status": r.status_code, "response": data, "employee_no": employee_no}
    except requests.RequestException as e:
        return {"ok": False, "status": 0, "response": {"error": str(e)}, "employee_no": employee_no}


def delete_face(employee_no: str, fd_id: str = "1", face_id: str = "1") -> dict:
    try:
        url = _base() + f"/ISAPI/Intelligent/FDLib/{fd_id}/picture/{face_id}?format=json&employeeNo={employee_no}"
    except RuntimeError as e:
        return {"ok": False, "status": 0, "response": {"error": str(e)}}
    try:
        r = requests.delete(url, auth=_auth(), timeout=settings.hik_timeout)
        try:
            data = r.json()
        except ValueError:
            data = {"raw": r.text[:1000]}
        return {"ok": r.status_code < 300, "status": r.status_code, "response": data}
    except requests.RequestException as e:
        return {"ok": False, "status": 0, "response": {"error": str(e)}}


# --- Jalur kirim ulang yang MENIMPA (dipakai tombol "Kirim ulang wajah ke terminal") ---
# Terminal tidak punya operasi "ganti foto": wajah lama harus dihapus dulu, kalau tidak
# satu orang berakhir punya dua wajah sekaligus. Nama diperbarui lewat PUT, bukan delete,
# supaya kartu/sandi yang menempel pada pengguna tidak ikut hilang.

_FDSEARCH_CACHE = None

def _search(endpoint: str, body: dict, key: str, timeout: int | None = None) -> tuple:
    """Pencarian ISAPI (read-only). Firmware lama memakai PUT, sebagian menerima POST."""
    try:
        url = _base() + endpoint
    except RuntimeError as e:
        return None, str(e)
    last = "terminal tidak menjawab"
    for verb in (requests.put, requests.post):
        try:
            r = verb(url, json=body, auth=_auth(), timeout=timeout or settings.hik_timeout)
        except requests.RequestException as e:
            last = str(e)
            continue
        try:
            data = r.json()
        except ValueError:
            last = f"bukan JSON (HTTP {r.status_code})"
            continue
        if r.status_code >= 400:
            last = f"HTTP {r.status_code}"
            continue
        return data.get(key) or {}, None
    return None, last


def device_user(employee_no: str) -> tuple:
    """Rekam pengguna di terminal lewat UserInfoSearch — satu-satunya baca yang diterima
    firmware DS-K1TA70MI-T V3.2.2 (FDSearch ditolak). Return (dict|None, error)."""
    eno = str(employee_no or "")[:32]
    body = {"UserInfoSearchCond": {"searchID": f"q{abs(hash(eno)) % 99999}", "searchResultPosition": 0,
                                   "maxResults": 32, "EmployeeNoList": [{"employeeNo": eno}]}}
    try:
        r = requests.post(_base() + "/ISAPI/AccessControl/UserInfo/Search?format=json",
                          json=body, auth=_auth(), timeout=settings.hik_timeout)
    except (requests.RequestException, RuntimeError) as e:
        return None, str(e)
    try:
        d = r.json()
    except ValueError:
        return None, f"bukan JSON (HTTP {r.status_code})"
    if r.status_code >= 400:
        return None, str(d.get("errorMsg") or f"HTTP {r.status_code}")
    users = (d.get("UserInfoSearch") or {}).get("UserInfo") or []
    users = [users] if isinstance(users, dict) else users
    for u in users:
        if str(u.get("employeeNo", "")).upper() == eno.upper():
            return u, None
    return None, None


def faces_on_device(employee_no: str) -> tuple:
    """Banyak wajah milik satu employee_no di terminal. Return (jumlah, error)."""
    u, err = device_user(employee_no)
    if err:
        return None, err
    if u is None:
        return 0, None
    try:
        return int(u.get("numOfFace") or 0), None
    except (TypeError, ValueError):
        return None, "numOfFace tidak terbaca"


def supports_face_listing() -> bool:
    """True bila firmware mampu mendaftar faceID (FDSearch). Ditanya sekali per proses."""
    global _FDSEARCH_CACHE
    if _FDSEARCH_CACHE is not None:
        return _FDSEARCH_CACHE
    _FDSEARCH_CACHE = False
    try:
        r = requests.get(_base() + "/ISAPI/Intelligent/FDLib/capabilities?format=json",
                         auth=_auth(), timeout=settings.hik_timeout)
        _FDSEARCH_CACHE = bool(r.json().get("isSuportFDSearch"))
    except (requests.RequestException, ValueError, RuntimeError):
        pass
    return _FDSEARCH_CACHE


def delete_user(employee_no: str) -> dict:
    """Hapus rekaman pengguna beserta wajah menempelnya (dipakai bila faceID tidak dapat dibaca)."""
    body = {"UserInfoDelCond": {"EmployeeNoList": [{"employeeNo": str(employee_no)[:32]}]}}
    try:
        r = requests.put(_base() + "/ISAPI/AccessControl/UserInfo/Delete?format=json",
                         json=body, auth=_auth(), timeout=settings.hik_timeout)
    except (requests.RequestException, RuntimeError) as e:
        return {"ok": False, "status": 0, "response": {"error": str(e)}}
    try:
        data = r.json()
    except ValueError:
        data = {"raw": r.text[:500]}
    return {"ok": r.status_code < 300 and str(data.get("statusCode", "1")) == "1",
            "status": r.status_code, "response": data}


def list_faces(employee_no: str, fd_id: str = "1") -> tuple:
    """Daftar faceID milik satu employee_no di FDLib. Return (face_id, error)."""
    body = {"FDSearchDescription": {"FDID": fd_id, "ownerID": "1",
                                    "searchResultPosition": 0, "maxResults": 100}}
    res, err = _search("/ISAPI/Intelligent/FDLib/FDSearch?format=json", body, "FDSearchResult")
    if res is None:
        return None, err
    faces = res.get("Face") or []
    if isinstance(faces, dict):
        faces = [faces]
    want = str(employee_no or "").upper()
    return [str(f.get("faceID")) for f in faces if str(f.get("employeeNo", "")).upper() == want], None


def name_on_device(employee_no: str) -> tuple:
    """Nama yang tersimpan di terminal. Return (nama, error)."""
    u, err = device_user(employee_no)
    if err:
        return None, err
    return (u or {}).get("name"), None



def update_user_name(employee_no: str, name: str) -> dict:
    """MENIMPA nama pada rekaman pengguna yang sudah ada (PUT, bukan POST tambah)."""
    body = {"UserInfo": {"employeeNo": str(employee_no)[:32], "name": (name or employee_no)[:64]}}
    try:
        url = _base() + "/ISAPI/AccessControl/UserInfo/Record?format=json"
        r = requests.put(url, json=body, auth=_auth(), timeout=settings.hik_timeout)
        try:
            data = r.json()
        except ValueError:
            data = {"raw": r.text[:500]}
        return {"ok": r.status_code < 300 and str(data.get("statusCode", "1")) == "1",
                "status": r.status_code, "response": data}
    except requests.RequestException as e:
        return {"ok": False, "status": 0, "response": {"error": str(e)}}


def face_quality(data: bytes) -> tuple:
    """Penjaga kualitas: (status, pesan). status = ok | no_face | skipped."""
    try:
        from python_api.services import face_embed
    except ImportError:
        return "skipped", "pemeriksaan wajah tidak tersedia"
    if face_embed.get_model() is None:
        return "skipped", f"model wajah tidak aktif ({face_embed.model_state()})"
    try:
        face_embed.extract_embedding(data)
    except ValueError as e:
        return "no_face", str(e)
    except Exception as e:  # noqa: BLE001
        return "skipped", f"pemeriksaan wajah dilewati: {e}"
    return "ok", None


def enroll_face_replace(employee_no: str, name: str, image_path: str,
                        fd_id: str = "1", face_id: str = "1") -> dict:
    """Hapus wajah lama lalu tanam wajah + nama terbaru. Jaminan akhir: satu wajah, nama baru."""
    out = {"employee_no": employee_no, "steps": []}

    def fail(code, msg, **extra):
        out.update({"ok": False, "error": msg, "error_code": code, **extra})
        return out

    if not employee_no:
        return fail("NO_EMPLOYEE_NO", "employee_no kosong, terminal tidak tahu ini siapa")
    if not os.path.exists(image_path):
        return fail("PHOTO_MISSING", f"Foto tidak ditemukan: {image_path}")
    try:
        img_bytes, _mime = _load_image_bytes(image_path)
    except (OSError, ValueError) as e:
        return fail("PHOTO_UNREADABLE", str(e))

    q, qmsg = face_quality(img_bytes)
    out["steps"].append({"step": "cek_wajah", "result": q, "note": qmsg})
    if q == "no_face":
        return fail("NO_FACE_IN_PHOTO",
                    f"Foto tidak memuat wajah yang layak ({qmsg}); wajah lama di terminal dipertahankan")

    n0, err = faces_on_device(employee_no)
    if n0 is None:
        return fail("TERMINAL_UNREADABLE", f"Terminal tidak dapat dibaca: {err}")
    out["wajah_sebelum"] = n0
    if n0:
        if supports_face_listing():
            ids, e0 = list_faces(employee_no, fd_id)
            if ids is None:
                return fail("TERMINAL_UNREADABLE", f"Daftar wajah tidak terbaca: {e0}")
            for old in ids:
                d = delete_face(employee_no, fd_id, old)
                out["steps"].append({"step": "hapus_wajah", "face_id": old, "ok": d.get("ok")})
                if not d.get("ok"):
                    return fail("DELETE_FACE_FAILED",
                                f"Wajah lama {old} gagal dihapus: {str(d.get('response'))[:200]}")
            out["faces_removed"] = len(ids)
        else:
            # Firmware tidak bisa menyebut faceID, jadi wajah lama dibuang bersama rekaman penggunanya.
            u, _ = device_user(employee_no)
            if int((u or {}).get("numOfCard") or 0) or str((u or {}).get("password") or "").strip():
                return fail("HAS_OTHER_CREDENTIAL",
                            f"{employee_no} punya kartu/sandi di terminal — hapus wajahnya lewat layar "
                            "terminal dulu supaya tidak jadi dua foto")
            d = delete_user(employee_no)
            out["steps"].append({"step": "hapus_pengguna", "ok": d.get("ok"), "status": d.get("status")})
            if not d.get("ok"):
                return fail("DELETE_FACE_FAILED",
                            f"Rekaman pengguna lama gagal dihapus: {str(d.get('response'))[:200]}")
            out["faces_removed"] = n0

        left_n, err2 = faces_on_device(employee_no)
        if left_n is None:
            return fail("TERMINAL_UNREADABLE", f"Terminal hilang setelah penghapusan: {err2}")
        if left_n:
            return fail("DELETE_NOT_CONFIRMED",
                        f"Terminal masih menyimpan {left_n} wajah lama, pengiriman dibatalkan "
                        "supaya tidak jadi dua foto untuk satu orang",
                        faces_remaining=left_n)
        out["steps"].append({"step": "verifikasi_kosong", "result": "ok"})

    _ensure_user(employee_no, name)
    up = update_user_name(employee_no, name)
    out["steps"].append({"step": "timpa_nama", "ok": up.get("ok"), "status": up.get("status")})

    new = enroll_face(employee_no, name, image_path, fd_id=fd_id, face_id=face_id)
    out["steps"].append({"step": "kirim_wajah", "ok": new.get("ok"), "status": new.get("status")})
    if not new.get("ok"):
        return fail("ENROLL_FAILED",
                    f"Wajah lama sudah terhapus tetapi wajah baru gagal masuk: {str(new.get('response'))[:200]}",
                    needs_retry=True)
    if new.get("already_exists"):
        return fail("STILL_DUPLICATE",
                    "Terminal menyebut wajah ini sudah ada setelah dibersihkan — periksa FDID/faceID",
                    needs_retry=True)

    final_n, e3 = faces_on_device(employee_no)
    final_name, e4 = name_on_device(employee_no)
    out["wajah_sesudah"] = final_n
    out["name_on_device"] = final_name
    if final_n is not None and final_n != 1:
        return fail("FACE_COUNT",
                    f"Jumlah wajah di terminal untuk {employee_no} = {final_n}, seharusnya 1",
                    faces_on_device=final_n)
    out["ok"] = True
    out["verified"] = final_n is not None
    out["message"] = f"Terminal diperbarui: {'1 wajah' if out['verified'] else 'verifikasi wajah tidak terbaca'}, " \
                     f"nama {final_name or name}"
    if out["verified"] and e4 is None and final_name:
        harapan = str(name or "")[:64].strip()
        if str(final_name).strip() != harapan:
            out["steps"].append({"step": "verifikasi_nama", "result": "mismatch",
                                 "device": final_name, "expected": harapan})
            out["name_mismatch"] = True
    return out
