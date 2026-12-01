import time
from fastapi import APIRouter
from python_api.core.security import ok

router = APIRouter()


@router.get("/health")
def health():
    return {**ok({"service": "python_api", "port": 8001, "v": "0.1.1"}), "timestamp": time.time()}
