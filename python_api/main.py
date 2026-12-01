from fastapi import FastAPI, HTTPException
from fastapi.responses import JSONResponse
from starlette.exceptions import HTTPException as StarHTTPException

from python_api.routers import face, health, hik, hik_sync, ocr, ocr_v6, presensi, registrasi, tamu

app = FastAPI(title="Absensi Python API", version="0.1.0")

app.include_router(health.router, prefix="/py", tags=["health"])
app.include_router(registrasi.router, prefix="/py", tags=["registrasi"])
app.include_router(tamu.router, prefix="/py", tags=["tamu"])
app.include_router(face.router, prefix="/py/face", tags=["face"])
app.include_router(presensi.router, prefix="/py/presensi", tags=["presensi"])
app.include_router(hik.router, prefix="/py/camera", tags=["camera"])
app.include_router(hik_sync.router, prefix="/py/camera", tags=["camera"])
app.include_router(ocr.router, prefix="/py", tags=["ocr"])
app.include_router(ocr_v6.router, prefix="/py", tags=["ocr-v6"])


@app.exception_handler(HTTPException)
@app.exception_handler(StarHTTPException)
async def _http(request, exc):
    detail = exc.detail if isinstance(exc.detail, dict) else {"success": False, "error": {"code": "ERROR", "message": str(exc.detail)}}
    return JSONResponse(status_code=exc.status_code, content=detail)


@app.exception_handler(Exception)
async def _unhandled(request, exc):
    return JSONResponse(status_code=500, content={"success": False, "error": {"code": "INTERNAL", "message": str(exc)}})
