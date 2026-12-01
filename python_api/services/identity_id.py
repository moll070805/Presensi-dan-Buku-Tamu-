import secrets


def normalize(value) -> str:
    return str(value or "").upper().strip()


def prefix_of(value) -> str | None:
    no = normalize(value)
    for p in ("MG", "TM", "PG"):
        if no.startswith(p):
            return p
    return None


def for_peserta(nim=None, given=None) -> str | None:
    g = normalize(given)
    if g.startswith("MG"):
        return g
    n = normalize(nim)
    return ("MG" + n) if n else None


def for_tamu(nik=None, given=None) -> str:
    g = normalize(given)
    if g.startswith("TM"):
        return g
    n = normalize(nik)
    if n:
        return "TM" + n
    return "TM" + secrets.token_hex(4).upper()


def for_pegawai(nip=None, pid=None, given=None) -> str | None:
    g = normalize(given)
    if g.startswith("PG"):
        return g
    n = normalize(nip)
    if n:
        return "PG" + n
    if pid not in (None, ""):
        return "PG" + str(pid).zfill(3)
    return None
