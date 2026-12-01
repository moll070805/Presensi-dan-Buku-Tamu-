import os
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent.parent.parent


def _load_dotenv(path: Path):
    if not path.exists():
        return
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        k, v = line.split("=", 1)
        k = k.strip()
        v = v.strip().strip('"').strip("'")
        if k and k not in os.environ:
            os.environ[k] = v


_load_dotenv(BASE_DIR / ".env")


class _Settings:
    db_host = os.environ.get("DB_HOST", "127.0.0.1")
    db_port = int(os.environ.get("DB_PORT") or 3306)
    db_database = os.environ.get("DB_DATABASE", "db_absensi")
    db_username = os.environ.get("DB_USERNAME", "root")
    db_password = os.environ.get("DB_PASSWORD", "")
    jwt_secret = os.environ.get("JWT_SECRET", "")
    jwt_ttl = int(os.environ.get("JWT_TTL", "60"))
    hik_event_secret = os.environ.get("HIK_EVENT_SECRET", "")
    hik_trusted_ips = [s.strip() for s in os.environ.get("HIK_TRUSTED_IPS", "192.168.100.10").split(",") if s.strip()]
    sync_secret = os.environ.get("SYNC_SECRET", "") or os.environ.get("HIK_EVENT_SECRET", "")
    face_threshold = float(os.environ.get("FACE_THRESHOLD", "0.6"))
    storage_path = str(BASE_DIR / "storage" / "app" / "public")
    db_tamu_host = os.environ.get("DB_TAMU_HOST", "127.0.0.1")
    db_tamu_port = int(os.environ.get("DB_TAMU_PORT", "3306") or 3306)
    db_tamu_database = os.environ.get("DB_TAMU_DATABASE", "db_buku_tamu")
    db_tamu_username = os.environ.get("DB_TAMU_USERNAME", "root")
    db_tamu_password = os.environ.get("DB_TAMU_PASSWORD", "")
    laravel_url = os.environ.get("LARAVEL_URL", "http://127.0.0.1:8000/api").rstrip("/")
    laravel_timeout = int(os.environ.get("LARAVEL_TIMEOUT", "10") or 10)
    hik_host = os.environ.get("HIK_HOST", "")
    hik_user = os.environ.get("HIK_USER", "admin")
    hik_pass = os.environ.get("HIK_PASS", "")
    hik_timeout = int(os.environ.get("HIK_TIMEOUT", "8") or 8)
    face_service_url = os.environ.get("FACE_SERVICE_URL", "http://127.0.0.1:5001").rstrip("/")
    tesseract_cmd = os.environ.get("TESSERACT_CMD", r"C:\Program Files\Tesseract-OCR\tesseract.exe")
    ocr_engine = os.environ.get("OCR_ENGINE", "auto")
    absen_masuk_awal = os.environ.get("ABSEN_MASUK_AWAL", "08:00")
    absen_masuk_akhir = os.environ.get("ABSEN_MASUK_AKHIR", "08:15")
    absen_terlambat_akhir = os.environ.get("ABSEN_TERLAMBAT_AKHIR", "12:30")
    absen_checkout_awal = os.environ.get("ABSEN_CHECKOUT_AWAL", "12:31")
    absen_checkout_akhir = os.environ.get("ABSEN_CHECKOUT_AKHIR", "17:00")
    hik_fresh_seconds = int(os.environ.get("HIK_FRESH_SECONDS", "300") or 300)
    hik_min_gap = int(os.environ.get("HIK_MIN_GAP", "30") or 30)


settings = _Settings()
