import importlib.util
import re
from pathlib import Path

from fastapi import APIRouter, File, HTTPException, Query, Request, UploadFile

from python_api.core.config import settings
from python_api.core.security import ok
from python_api.services.face_embed import decode_image, model_state

router = APIRouter()

_spec = importlib.util.spec_from_file_location(
    "face_service_legacy",
    str(Path(__file__).resolve().parent.parent.parent / "face-service.py"),
)
_legacy = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(_legacy)


def _ocr_state():
    if _legacy._ocr is not None:
        return "easyocr"
    if _legacy._ocr_error is not None:
        return "unavailable"
    return "lazy"


@router.get("/ocr-status")
def ocr_status():
    online = _legacy._ocr is not None or _legacy._ocr_error is None
    return ok({"online": online, "ocr": _ocr_state(), "model": model_state(), "error": _legacy._ocr_error})


@router.post("/ocr-ktp")
def ocr_ktp(foto: UploadFile = File(...)):
    foto.file.seek(0)
    data = foto.file.read()
    if not data:
        raise HTTPException(status_code=400, detail={"success": False, "error": {"code": "EMPTY_FILE", "message": "file kosong"}})
    img = decode_image(data)
    if img is None:
        raise HTTPException(status_code=400, detail={"success": False, "error": {"code": "INVALID_IMAGE", "message": "file bukan gambar valid"}})
    reader = _legacy.get_ocr()
    if reader is None:
        raise HTTPException(status_code=503, detail={"success": False, "error": {"code": "OCR_NOT_INSTALLED", "message": f"NOT_INSTALLED: mesin OCR belum tersedia: {_legacy._ocr_error}"}})
    import cv2
    h0, w0 = img.shape[:2]
    if min(h0, w0) < 240 or max(h0, w0) < 500:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "OCR_UNREADABLE", "message": "UNREADABLE: Gambar KTP terlalu kecil/buram."}, "data": {"raw_lines": []}})
    if cv2.Laplacian(cv2.cvtColor(img, cv2.COLOR_BGR2GRAY), cv2.CV_64F).var() < 50:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "OCR_UNREADABLE", "message": "UNREADABLE: Gambar KTP blur/goyang."}, "data": {"raw_lines": []}})
    variants = _legacy.preprocess_variants(img)
    raw = _legacy.collect_results(reader, variants)
    parsed, _ = _legacy.parse_from_results(raw, variants[0][1].shape[0])
    if not any([parsed.get("nik"), parsed.get("nama_lengkap"), parsed.get("tanggal_lahir"), parsed.get("alamat")]):
        detail = {"success": False, "error": {"code": "OCR_UNREADABLE", "message": "UNREADABLE: teks KTP tidak terbaca."}, "data": {"raw_lines": parsed.get("raw_lines", [])[:20]}}
        raise HTTPException(status_code=422, detail=detail)
    tanggal = parsed.get("tanggal_lahir")
    if tanggal and not re.match(r"^\d{4}-\d{2}-\d{2}$", str(tanggal)):
        parsed["tanggal_lahir"] = None
    nik = re.sub(r"\D", "", str(parsed.get("nik") or ""))
    parsed["nik"] = nik if len(nik) == 16 else None
    core_keys = ("nik", "nama_lengkap", "tempat_lahir", "tanggal_lahir", "alamat")
    extra_keys = ("jenis_kelamin", "agama", "pekerjaan", "status_kawin", "rt", "rw")
    missing = [k for k in core_keys if not parsed.get(k)]
    parsed["missing"] = missing
    parsed["missing_extra"] = [k for k in extra_keys if not parsed.get(k)]
    parsed["partial"] = len(missing) > 0
    return ok(parsed, "KTP terbaca. Periksa lalu lengkapi data yang kurang.")


def _v6_available() -> bool:
    return (settings.ocr_engine or "auto").lower() in ("auto", "v6", "tesseract", "paddle")


@router.post("/ocr-ktp-v6")
async def ocr_ktp_v6_legacy(request: Request, target: str = Query("auto"),
                            debug: bool = Query(False)):
    """Kontrak lama tapi mesin V6. Terima field `foto` (Laravel) atau `file` (baru). Fallback EasyOCR bila V6 off."""
    from python_api.services import ocr_v6 as v6
    form = await request.form()
    up = form.get("foto", form.get("file"))
    if up is None or not hasattr(up, "read"):
        raise HTTPException(status_code=400, detail={"success": False, "error": {"code": "EMPTY_FILE", "message": "field 'foto' wajib diisi"}})
    try:
        up.file.seek(0)
        data = up.file.read()
    except Exception:  # noqa: BLE001
        raise HTTPException(status_code=400, detail={"success": False, "error": {"code": "EMPTY_FILE", "message": "file kosong"}})
    if not data:
        raise HTTPException(status_code=400, detail={"success": False, "error": {"code": "EMPTY_FILE", "message": "file kosong"}})
    if _v6_available():
        try:
            full = v6.process_image_bytes(data, target=target, debug=debug)
            legacy = v6.to_legacy(full)
            if debug:
                legacy["v6"] = {k: full.get(k) for k in ("ocr_engine", "nik", "registration_prefill", "prefill_status", "debug") if k in full}
            return ok(legacy, "KTP terbaca (V6). Periksa lalu lengkapi data yang kurang.")
        except ValueError as e:
            msg = str(e)
            if "maksimal 5 MB" in msg:
                raise HTTPException(status_code=413, detail={"success": False, "error": {"code": "FILE_TOO_LARGE", "message": msg}})
            raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "OCR_UNREADABLE", "message": f"UNREADABLE: {msg}"}, "data": {"raw_lines": []}})
        except RuntimeError as e:
            if (settings.ocr_engine or "auto").lower() not in ("auto",):
                raise HTTPException(status_code=503, detail={"success": False, "error": {"code": "OCR_NOT_INSTALLED", "message": f"NOT_INSTALLED: {e}"}})
    up.file.seek(0)
    return ocr_ktp(up)
