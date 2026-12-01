from sqlalchemy import create_engine
from sqlalchemy.orm import declarative_base, sessionmaker
from urllib.parse import quote_plus
from .config import settings

pwd = quote_plus(settings.db_password)
url = f"mysql+pymysql://{settings.db_username}:{pwd}@{settings.db_host}:{settings.db_port}/{settings.db_database}?charset=utf8mb4"

engine = create_engine(url, pool_pre_ping=True)
SessionLocal = sessionmaker(autocommit=False, autoflush=False, bind=engine)
Base = declarative_base()

pwd_tamu = quote_plus(settings.db_tamu_password)
url_tamu = (
    f"mysql+pymysql://{settings.db_tamu_username}:{pwd_tamu}"
    f"@{settings.db_tamu_host}:{settings.db_tamu_port}/{settings.db_tamu_database}?charset=utf8mb4"
)

engine_tamu = create_engine(url_tamu, pool_pre_ping=True)
SessionTamu = sessionmaker(autocommit=False, autoflush=False, bind=engine_tamu)


def get_db():
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()


def get_db_tamu():
    db = SessionTamu()
    try:
        yield db
    finally:
        db.close()
