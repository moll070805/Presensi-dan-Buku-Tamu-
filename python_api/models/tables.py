from sqlalchemy import BigInteger, Boolean, Column, Date, DateTime, Enum, ForeignKey, Integer, String, Text, bindparam, inspect, text
from sqlalchemy.sql import func
from python_api.core.db import Base

_HAS_PEMBIMBING = {"v": None}


def _resolve_bind(bind=None):
    if bind is not None and not isinstance(bind, str):
        try:
            if hasattr(bind, "get_bind"):
                return bind.get_bind()
        except Exception:
            pass
        if hasattr(bind, "bind"):
            try:
                b = bind.bind
                if b is not None:
                    return b
            except Exception:
                pass
        return bind
    try:
        from python_api.core.db import engine
        return engine
    except Exception:
        return None


def has_pembimbing_col(bind=None):
    if _HAS_PEMBIMBING["v"] is not None:
        return _HAS_PEMBIMBING["v"]
    try:
        eng = _resolve_bind(bind)
        if eng is None:
            return True
        insp = inspect(eng)
        cols = [c["name"] for c in insp.get_columns("peserta_magang")]
        _HAS_PEMBIMBING["v"] = "pembimbing_user_id" in cols
        return _HAS_PEMBIMBING["v"]
    except Exception:
        return True


def get_pembimbing_map(db, peserta_ids):
    if not peserta_ids or not has_pembimbing_col(db.bind):
        return {}
    try:
        stmt = text("SELECT peserta_id, pembimbing_user_id FROM peserta_magang WHERE peserta_id IN :ids").bindparams(
            bindparam("ids", expanding=True)
        )
        rows = db.execute(stmt, {"ids": list(peserta_ids)}).all()
        return {r[0]: r[1] for r in rows}
    except Exception:
        return {}


def get_binaan_ids(db, user_id):
    if not has_pembimbing_col(db.bind):
        return None
    try:
        rows = db.execute(
            text("SELECT peserta_id FROM peserta_magang WHERE pembimbing_user_id = :uid"),
            {"uid": user_id},
        ).all()
        return [r[0] for r in rows]
    except Exception:
        return None


class User(Base):
    __tablename__ = "users"
    id = Column(String(36), primary_key=True)
    username = Column(String(50), unique=True, nullable=False)
    nama_lengkap = Column(String(150))
    password = Column(String(255), nullable=False)
    email = Column(String(100), unique=True)
    foto = Column(String(255))
    no_telp = Column(String(30))
    alamat = Column(Text)
    role = Column(Enum("admin", "petugas", "peserta", "pembimbing", "kabid", "pengelola"), nullable=False, default="peserta")
    is_active = Column(Boolean, default=True, nullable=False)
    last_login_at = Column(DateTime)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


class Agama(Base):
    __tablename__ = "agama"
    agama_id = Column(Integer, primary_key=True, autoincrement=True)
    nama_agama = Column(String(30), unique=True, nullable=False)


class Jabatan(Base):
    __tablename__ = "jabatan"
    jabatan_id = Column(Integer, primary_key=True, autoincrement=True)
    nama_jabatan = Column(String(100), unique=True, nullable=False)


class UnitOrganisasi(Base):
    __tablename__ = "unit_organisasi"
    unit_organisasi_id = Column(Integer, primary_key=True, autoincrement=True)
    nama_unit = Column(String(150), unique=True, nullable=False)


class StatusPegawai(Base):
    __tablename__ = "status_pegawai"
    status_pegawai_id = Column(Integer, primary_key=True, autoincrement=True)
    nama_status = Column(String(50), unique=True, nullable=False)


class PangkatGolongan(Base):
    __tablename__ = "pangkat_golongan"
    pangkat_golongan_id = Column(Integer, primary_key=True, autoincrement=True)
    nama_pangkat = Column(String(100), unique=True, nullable=False)


class Pegawai(Base):
    __tablename__ = "pegawai"
    pegawai_id = Column(BigInteger, primary_key=True, autoincrement=True)
    nip = Column(String(18), unique=True, nullable=False)
    employee_no = Column(String(32), unique=True)
    nama = Column(String(100), nullable=False)
    photo_profile = Column(String(255))
    phone = Column(String(20))
    email = Column(String(100))
    agama_id = Column(Integer, ForeignKey("agama.agama_id"))
    jenis_kelamin = Column(Enum("Laki-laki", "Perempuan"), nullable=False)
    tempat_lahir = Column(String(100))
    tanggal_lahir = Column(Date)
    status_pegawai_id = Column(Integer, ForeignKey("status_pegawai.status_pegawai_id"))
    jabatan_id = Column(Integer, ForeignKey("jabatan.jabatan_id"))
    unit_organisasi_id = Column(Integer, ForeignKey("unit_organisasi.unit_organisasi_id"))
    pangkat_golongan_id = Column(Integer, ForeignKey("pangkat_golongan.pangkat_golongan_id"))
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


class CaptureWajahAbsensi(Base):
    __tablename__ = "capture_wajah_absensi"
    capture_id = Column(BigInteger, primary_key=True, autoincrement=True)
    peserta_id = Column(BigInteger, ForeignKey("peserta_magang.peserta_id"), nullable=False)
    camera_id = Column(BigInteger, ForeignKey("camera_absensi.camera_id"))
    jenis_capture = Column(Enum("registrasi_depan", "registrasi_kiri", "registrasi_kanan", "recognition"), nullable=False)
    file_path = Column(String(255), nullable=False)
    captured_at = Column(DateTime, nullable=False)
    created_at = Column(DateTime)


class PesertaMagang(Base):
    __tablename__ = "peserta_magang"
    peserta_id = Column(BigInteger, primary_key=True, autoincrement=True)
    nama = Column(String(100), nullable=False)
    nik = Column(String(30))
    nim = Column(String(30))
    nama_lembaga = Column(String(150))
    program_studi = Column(String(150))
    bidang_magang = Column(String(150))
    periode_mulai = Column(Date)
    periode_selesai = Column(Date)
    jenis_kelamin = Column(Enum("L", "P"), nullable=False, default="L")
    agama_id = Column(Integer)
    pembimbing_lembaga = Column(String(100))
    pembimbing_user_id = Column(String(36))
    status = Column(Enum("aktif", "selesai", "nonaktif"), nullable=False, default="aktif")
    user_id = Column(String(36), unique=True)
    employee_no = Column(String(32), unique=True)
    tempat_lahir = Column(String(100))
    tanggal_lahir = Column(Date)
    alamat = Column(Text)
    foto_profil = Column(String(255))
    foto_ktp = Column(String(255))
    verified = Column(Boolean, default=False, nullable=False)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


Peserta = PesertaMagang


class WajahPeserta(Base):
    __tablename__ = "wajah_peserta"
    wajah_id = Column(BigInteger, primary_key=True, autoincrement=True)
    peserta_id = Column(BigInteger, ForeignKey("peserta_magang.peserta_id"), nullable=False)
    foto_wajah_depan = Column(String(255))
    foto_wajah_kiri = Column(String(255))
    foto_wajah_kanan = Column(String(255))
    face_embedding = Column(Text)
    embedding_model = Column(String(100))
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


class Presensi(Base):
    __tablename__ = "presensi"
    id = Column(String(36), primary_key=True)
    peserta_id = Column(BigInteger, ForeignKey("peserta_magang.peserta_id"), nullable=False)
    camera_id = Column(BigInteger, ForeignKey("camera_absensi.camera_id"))
    wajah_id = Column(BigInteger, ForeignKey("wajah_peserta.wajah_id"))
    hik_event_id = Column(BigInteger, ForeignKey("hikvision_events.event_id"))
    waktu_in = Column(DateTime, nullable=False)
    waktu_out = Column(DateTime)
    foto_in = Column(String(255))
    foto_out = Column(String(255))
    status = Column(Enum("masuk", "keluar", "terlambat"), nullable=False, default="masuk")
    catatan = Column(Text)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


class CameraAbsensi(Base):
    __tablename__ = "camera_absensi"
    camera_id = Column(BigInteger, primary_key=True, autoincrement=True)
    nama_camera = Column(String(100), nullable=False)
    jenis_camera = Column(Enum("hikvision", "webcam", "cctv"), nullable=False)
    lokasi = Column(String(150))
    device_identifier = Column(String(150), unique=True)
    ip_address = Column(String(45))
    status = Column(Enum("aktif", "nonaktif"), nullable=False, default="aktif")
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


class HikvisionEvent(Base):
    __tablename__ = "hikvision_events"
    event_id = Column(BigInteger, primary_key=True, autoincrement=True)
    camera_id = Column(BigInteger, ForeignKey("camera_absensi.camera_id"), nullable=False)
    serial_no = Column(String(100), nullable=False)
    employee_no = Column(String(32))
    wajah_id = Column(BigInteger, ForeignKey("wajah_peserta.wajah_id"))
    peserta_id = Column(BigInteger, ForeignKey("peserta_magang.peserta_id"))
    tamu_id = Column(String(36))
    pegawai_id = Column(BigInteger, ForeignKey("pegawai.pegawai_id"))
    occurred_at = Column(DateTime, nullable=False)
    processed_at = Column(DateTime)
    result = Column(Enum("menunggu", "presensi", "tamu", "tidak_dikenal", "gagal", "pegawai"), nullable=False, default="menunggu")
    error_message = Column(String(255))
    created_at = Column(DateTime, server_default=func.now())


class IdentitasHikvision(Base):
    __tablename__ = "identitas_hikvision"
    identitas_id = Column(BigInteger, primary_key=True, autoincrement=True)
    camera_id = Column(BigInteger, ForeignKey("camera_absensi.camera_id"), nullable=False)
    employee_no = Column(String(32), nullable=False)
    jenis_identitas = Column(Enum("peserta", "tamu", "pegawai"), nullable=False)
    peserta_id = Column(BigInteger, ForeignKey("peserta_magang.peserta_id"))
    tamu_id = Column(String(36))
    pegawai_id = Column(BigInteger, ForeignKey("pegawai.pegawai_id"))
    status_sync = Column(Enum("menunggu", "berhasil", "gagal"), nullable=False, default="menunggu")
    synced_at = Column(DateTime)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


class LoginLog(Base):
    __tablename__ = "login_log"
    log_id = Column(BigInteger, primary_key=True, autoincrement=True)
    user_id = Column(String(36))
    username_attempted = Column(String(50))
    waktu_login = Column(DateTime, nullable=False)
    ip_address = Column(String(45))
    status_login = Column(Enum("berhasil", "gagal"), nullable=False)
    keterangan = Column(String(255))
    created_at = Column(DateTime)


class Tamu(Base):
    __tablename__ = "tamu"
    id = Column(String(36), primary_key=True)
    nama = Column(String(100), nullable=False)
    nik = Column(String(30))
    alamat = Column(Text)
    instansi = Column(String(100))
    no_telp = Column(String(20))
    email = Column(String(100))
    foto = Column(String(255))
    foto_wajah_kiri = Column(String(255))
    foto_wajah_kanan = Column(String(255))
    employee_no = Column(String(50), unique=True)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)


class TamuFaceData(Base):
    __tablename__ = "tamu_face_data"
    id = Column(String(36), primary_key=True)
    tamu_id = Column(String(36), ForeignKey("tamu.id"), nullable=False)
    embedding = Column(Text, nullable=False)
    foto_wajah = Column(String(255), nullable=False)
    foto_wajah_kiri = Column(String(255))
    foto_wajah_kanan = Column(String(255))
    is_primary = Column(Boolean, default=False, nullable=False)
    created_at = Column(DateTime)
    updated_at = Column(DateTime)
