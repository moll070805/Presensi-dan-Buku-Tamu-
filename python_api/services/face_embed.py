import secrets
from pathlib import Path

import cv2
import numpy as np
from fastapi import HTTPException, UploadFile

from python_api.core.config import settings

STORAGE = Path(settings.storage_path)
STORAGE.mkdir(parents=True, exist_ok=True)

ALLOWED_IMG = {".jpg", ".jpeg", ".png"}

_model = None
_model_error = None


def get_model():
    global _model, _model_error
    if _model is not None or _model_error is not None:
        return _model
    try:
        import os as _os
        from pathlib import Path as _P
        if _os.environ.get("FACE_MODEL", "auto") == "dummy":
            _model_error = "mode dummy (FACE_MODEL=dummy)"
            return None
        d = _P.home() / ".insightface" / "models" / "buffalo_l"
        onnx = list(d.glob("*.onnx")) if d.is_dir() else []
        big = sum(1 for f in onnx if f.stat().st_size > 10 * 1024 * 1024)
        if big < 3:
            _model_error = "model insightface belum terunduh (pakai dummy)"
            return None
        from insightface.app import FaceAnalysis
        fa = FaceAnalysis(name="buffalo_l", providers=["CPUExecutionProvider"])
        fa.prepare(ctx_id=0, det_size=(640, 640))
        _model = fa
    except Exception as e:
        _model_error = str(e)
    return _model


def model_state():
    if _model is not None:
        return "insightface"
    if _model_error is not None:
        return "unavailable"
    return "lazy"


def dummy_embedding(img):
    gray = cv2.resize(cv2.cvtColor(img, cv2.COLOR_BGR2GRAY), (16, 16))
    flat = gray.flatten().astype(np.float32)
    flat = (flat - flat.mean()) / (flat.std() + 1e-6)
    emb = np.tile(flat, 2)[:512].astype(float).tolist()
    norm = float(np.linalg.norm(emb)) or 1.0
    return [v / norm for v in emb]


def decode_image(data: bytes):
    return cv2.imdecode(np.frombuffer(data, np.uint8), cv2.IMREAD_COLOR)


def extract_embedding(data: bytes):
    img = decode_image(data)
    if img is None:
        raise ValueError("file bukan gambar valid")
    model = get_model()
    if model is not None:
        faces = model.get(img)
        if not faces:
            raise ValueError("wajah tidak terdeteksi")
        faces.sort(key=lambda f: (f.bbox[2] - f.bbox[0]) * (f.bbox[3] - f.bbox[1]), reverse=True)
        return faces[0].normed_embedding.astype(float).tolist(), None
    return dummy_embedding(img), (_model_error or "model dummy")


def cosine_distance(a, b):
    dot = sum(x * (y or 0) for x, y in zip(a, b))
    n1 = sum(x * x for x in a)
    n2 = sum((y or 0) ** 2 for y in b)
    if not n1 or not n2:
        return 1.0
    return 1 - dot / ((n1 ** 0.5) * (n2 ** 0.5))


def save_upload(f: UploadFile, prefix: str, max_mb: int = 8) -> str:
    f.file.seek(0)
    data = f.file.read()
    f.file.seek(0)
    if not data:
        raise HTTPException(status_code=400, detail={"success": False, "error": {"code": "EMPTY_FILE", "message": "file kosong"}})
    if len(data) > max_mb * 1024 * 1024:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "FILE_TOO_LARGE", "message": f"maks {max_mb}MB"}})
    name = (f.filename or "file.jpg").lower()
    ext = "." + name.rsplit(".", 1)[-1] if "." in name else ".jpg"
    if ext not in ALLOWED_IMG:
        raise HTTPException(status_code=422, detail={"success": False, "error": {"code": "INVALID_TYPE", "message": "tipe harus jpg/jpeg/png"}})
    rel = f"{prefix}{secrets.token_hex(5)}{ext}"
    dest = STORAGE / rel
    dest.parent.mkdir(parents=True, exist_ok=True)
    dest.write_bytes(data)
    return rel.replace("\\", "/")
