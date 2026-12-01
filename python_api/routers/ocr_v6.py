from fastapi import APIRouter, File, HTTPException, Query, UploadFile

from python_api.core.security import ok
from python_api.services import ocr_v6

router = APIRouter()

ALLOWED_TYPES = {"image/jpeg", "image/png", "image/jpg"}


@router.get("/ocr/health")
def ocr_health():
    tess = ocr_v6.tesseract_status()
    paddle = ocr_v6.paddle_status()
    online = tess.get("available", False) or paddle.get("available", False)
    return ok({"online": online, "ocr": "tesseract+paddleocr" if online else "unavailable",
               "tesseract": tess, "paddleocr": paddle,
               "engine": "v6", "fallback": "easyocr-legacy"})


@router.post("/ocr/ktp")
async def ocr_ktp_v6(file: UploadFile = File(...),
                     target: str = Query("auto"),
                     debug: bool = Query(False)):
    if (file.content_type or "") not in ALLOWED_TYPES:
        raise HTTPException(status_code=422, detail={"success": False, "error": {
            "code": "INVALID_TYPE", "message": "File harus berupa gambar JPG atau PNG."}})
    try:
        data = await file.read(ocr_v6.MAX_IMAGE_SIZE + 1)
    except Exception:  # noqa: BLE001
        raise HTTPException(status_code=400, detail={"success": False, "error": {
            "code": "EMPTY_FILE", "message": "file kosong"}})
    try:
        return ok(ocr_v6.process_image_bytes(data, target=target, debug=debug),
                  "KTP terbaca. Periksa lalu lengkapi data yang kurang.")
    except ValueError as e:
        msg = str(e)
        if "maksimal 5 MB" in msg:
            raise HTTPException(status_code=413, detail={"success": False, "error": {
                "code": "FILE_TOO_LARGE", "message": msg}})
        raise HTTPException(status_code=422, detail={"success": False, "error": {
            "code": "OCR_UNREADABLE", "message": f"UNREADABLE: {msg}"}, "data": {"raw_lines": []}})
    except RuntimeError as e:
        raise HTTPException(status_code=503, detail={"success": False, "error": {
            "code": "OCR_NOT_INSTALLED", "message": f"NOT_INSTALLED: {e}"}})
