"""OCR KTP V6 fixed: Tesseract cepat + PaddleOCR fallback, kontrak lama tetap jalan.

Perbaikan dari kode user:
- hapus dead code (full-image fallback + narrow sweep tak terpakai di endpoint)
- Paddle terima RGB (input OpenCV BGR dikonversi dulu)
- health cek exe + traineddata asli, bukan klaim statis
- allow image/jpg + quality gate kecil/blur (422 sama seperti service lama)
- budget total 22dtk + early-stop agar tak kena timeout Laravel 25dtk
- isi tempat_lahir/tanggal_lahir Y-m-d (V6 asli hanya untuk validasi)
- adapter ke kontrak lama {nik, nama_lengkap, ... raw_lines, missing}
"""
import os
import re
import shutil
import time

import cv2
import numpy as np

try:
    import pytesseract
    _HAS_TESS = True
except Exception as _e:  # noqa: BLE001
    pytesseract = None
    _HAS_TESS = False
    _TESS_IMPORT_ERROR = str(_e)
else:
    _TESS_IMPORT_ERROR = None

try:
    from paddleocr import PaddleOCR
    _HAS_PADDLE_IMPORT = True
    _PADDLE_IMPORT_ERROR = None
except Exception as _e:  # noqa: BLE001
    PaddleOCR = None
    _HAS_PADDLE_IMPORT = False
    _PADDLE_IMPORT_ERROR = str(_e)

_TESS_CMD = os.environ.get("TESSERACT_CMD", r"C:\Program Files\Tesseract-OCR\tesseract.exe")
if _HAS_TESS and _TESS_CMD and os.path.exists(_TESS_CMD):
    try:
        pytesseract.pytesseract.tesseract_cmd = _TESS_CMD
    except Exception:  # noqa: BLE001
        pass

MAX_IMAGE_SIZE = 5 * 1024 * 1024
OCR_TIMEOUT = 15
TARGET_WIDTH = 1800
KTP_WIDTH = 1600
KTP_HEIGHT = 1010
TOTAL_BUDGET = 22

MONTHS_ID = {"januari": "01", "februari": "02", "maret": "03", "april": "04", "mei": "05",
             "juni": "06", "juli": "07", "agustus": "08", "september": "09",
             "oktober": "10", "november": "11", "desember": "12"}

_paddle_engine = None
_paddle_init_error = None


def tesseract_status():
    if not _HAS_TESS:
        return {"available": False, "error": _TESS_IMPORT_ERROR or "pytesseract belum install"}
    exe = shutil.which("tesseract") or (_TESS_CMD if _TESS_CMD and os.path.exists(_TESS_CMD) else None)
    if not exe:
        return {"available": False, "error": f"tesseract.exe tidak ketemu ({_TESS_CMD})"}
    try:
        ver = str(pytesseract.get_tesseract_version())
    except Exception as e:  # noqa: BLE001
        return {"available": False, "error": str(e)}
    langs = ""
    try:
        langs = str(pytesseract.get_languages())
    except Exception:  # noqa: BLE001
        pass
    missing = [l for l in ("ind", "eng") if l not in langs] if langs else []
    return {"available": True, "exe": exe, "version": ver,
            "langs": langs, "missing_langs": missing}


def paddle_status():
    if not _HAS_PADDLE_IMPORT:
        return {"available": False, "error": _PADDLE_IMPORT_ERROR or "paddleocr belum install"}
    return {"available": True, "loaded": _paddle_engine is not None, "error": _paddle_init_error}


def get_paddle_engine():
    global _paddle_engine, _paddle_init_error
    if _paddle_engine is not None:
        return _paddle_engine
    if not _HAS_PADDLE_IMPORT:
        _paddle_init_error = _PADDLE_IMPORT_ERROR or "PaddleOCR tidak dapat di-import."
        return None
    try:
        try:
            _paddle_engine = PaddleOCR(lang="id", ocr_version="PP-OCRv5",
                                       use_doc_orientation_classify=False,
                                       use_doc_unwarping=False,
                                       use_textline_orientation=False, device="cpu")
        except TypeError:
            _paddle_engine = PaddleOCR(lang="id")
        _paddle_init_error = None
        return _paddle_engine
    except Exception as e:  # noqa: BLE001
        _paddle_init_error = str(e)
        return None


def detect_labels(text):
    patterns = {
        "NIK": r"\bNIK\b", "NAMA": r"\bNAMA\b",
        "TEMPAT/TGL LAHIR": r"\bTEMPAT\b|\bLAHIR\b",
        "JENIS KELAMIN": r"\bJENIS\s+KELAMIN\b", "ALAMAT": r"\bALAMAT\b",
        "RT/RW": r"\bRT\s*/?\s*RW\b", "KEL/DESA": r"\bKEL\s*/?\s*DESA\b|\bKELURAHAN\b",
        "KECAMATAN": r"\bKECAMATAN\b", "AGAMA": r"\bAGAMA\b",
        "STATUS PERKAWINAN": r"\bSTATUS\s+PERKAWINAN\b", "PEKERJAAN": r"\bPEKERJAAN\b",
        "KEWARGANEGARAAN": r"\bKEWARGANEGARAAN\b", "BERLAKU HINGGA": r"\bBERLAKU\s+HINGGA\b",
    }
    upper = (text or "").upper()
    return [label for label, pat in patterns.items() if re.search(pat, upper)]


def normalize_image_size(image):
    h, w = image.shape[:2]
    if w == TARGET_WIDTH or w <= 0:
        return image
    scale = TARGET_WIDTH / w
    interp = cv2.INTER_AREA if w > TARGET_WIDTH else cv2.INTER_CUBIC
    return cv2.resize(image, None, fx=scale, fy=scale, interpolation=interp)


def validate_nik_structure(nik):
    if not re.fullmatch(r"\d{16}", nik or ""):
        return False
    try:
        day_code, month = int(nik[6:8]), int(nik[8:10])
        day = day_code - 40 if day_code > 40 else day_code
        return 1 <= day <= 31 and 1 <= month <= 12
    except ValueError:
        return False


def find_16_digit_candidates(text):
    candidates = []
    for m in re.findall(r"(?<!\d)(\d{16})(?!\d)", text or ""):
        if validate_nik_structure(m) and m not in candidates:
            candidates.append(m)
    for line in (text or "").splitlines():
        digits = re.sub(r"\D", "", line)
        if len(digits) == 16 and validate_nik_structure(digits) and digits not in candidates:
            candidates.append(digits)
    return candidates


def order_points(points):
    rect = np.zeros((4, 2), dtype=np.float32)
    points = np.asarray(points, dtype=np.float32)
    s = points.sum(axis=1)
    d = np.diff(points, axis=1).reshape(-1)
    rect[0] = points[np.argmin(s)]
    rect[2] = points[np.argmax(s)]
    rect[1] = points[np.argmin(d)]
    rect[3] = points[np.argmax(d)]
    return rect


def warp_card(image, points):
    rect = order_points(points)
    dst = np.array([[0, 0], [KTP_WIDTH - 1, 0], [KTP_WIDTH - 1, KTP_HEIGHT - 1],
                    [0, KTP_HEIGHT - 1]], dtype=np.float32)
    m = cv2.getPerspectiveTransform(rect, dst)
    return cv2.warpPerspective(image, m, (KTP_WIDTH, KTP_HEIGHT))


def detect_ktp_card(image):
    original = image.copy()
    h, w = image.shape[:2]
    max_w, scale = 1200, 1.0
    resized = image.copy()
    if w > max_w:
        scale = max_w / w
        resized = cv2.resize(image, None, fx=scale, fy=scale, interpolation=cv2.INTER_AREA)
    gray = cv2.cvtColor(resized, cv2.COLOR_BGR2GRAY)
    blurred = cv2.GaussianBlur(gray, (5, 5), 0)
    edges = cv2.Canny(blurred, 50, 150)
    kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (5, 5))
    edges = cv2.morphologyEx(edges, cv2.MORPH_CLOSE, kernel, iterations=2)
    contours, _ = cv2.findContours(edges, cv2.RETR_LIST, cv2.CHAIN_APPROX_SIMPLE)
    contours = sorted(contours, key=cv2.contourArea, reverse=True)[:30]
    area_all = resized.shape[0] * resized.shape[1]
    for c in contours:
        if cv2.contourArea(c) < area_all * 0.10:
            continue
        approx = cv2.approxPolyDP(c, 0.02 * cv2.arcLength(c, True), True)
        if len(approx) != 4:
            continue
        x, y, bw, bh = cv2.boundingRect(approx)
        if bh == 0 or not 1.15 <= bw / bh <= 2.30:
            continue
        pts = approx.reshape(4, 2) / scale
        return {"detected": True, "method": "contour_perspective",
                "image": warp_card(original, pts),
                "corners": [{"x": int(p[0]), "y": int(p[1])} for p in order_points(pts)]}
    return {"detected": False, "method": "fallback_original", "image": original, "corners": []}


def make_general_variants(image):
    gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    denoised = cv2.bilateralFilter(gray, 7, 50, 50)
    _, binary = cv2.threshold(denoised, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)
    return {"denoised": denoised, "binary": binary}


def run_general_ocr(image, source_name, use_binary=True, deadline=None):
    variants = make_general_variants(image)
    if not use_binary:
        variants = {"denoised": variants["denoised"]}
    out = []
    for vname, proc in variants.items():
        if deadline is not None and time.perf_counter() > deadline:
            out.append({"source": source_name, "variant": vname, "psm": 11,
                        "status": "skipped_budget", "text": "", "nik_candidates": [],
                        "recognized_labels": [], "label_count": 0, "text_length": 0})
            continue
        start = time.perf_counter()
        try:
            text = pytesseract.image_to_string(proc, lang="ind+eng",
                                               config="--oem 3 --psm 11",
                                               timeout=OCR_TIMEOUT).strip()
            out.append({"source": source_name, "variant": vname, "psm": 11, "status": "success",
                        "processing_time_seconds": round(time.perf_counter() - start, 2),
                        "label_count": len(detect_labels(text)),
                        "recognized_labels": detect_labels(text),
                        "nik_candidates": find_16_digit_candidates(text),
                        "text_length": len(text), "text": text})
        except RuntimeError:
            out.append({"source": source_name, "variant": vname, "psm": 11, "status": "timeout",
                        "processing_time_seconds": OCR_TIMEOUT, "label_count": 0,
                        "recognized_labels": [], "nik_candidates": [], "text_length": 0, "text": ""})
        except Exception as e:  # noqa: BLE001 - TesseractError dll
            out.append({"source": source_name, "variant": vname, "psm": 11, "status": "error",
                        "error": str(e), "label_count": 0, "recognized_labels": [],
                        "nik_candidates": [], "text_length": 0, "text": ""})
    return out


def _paddle_payload(result_object):
    try:
        data = result_object.json
        data = data() if callable(data) else data
        if not isinstance(data, dict):
            return {}
        if isinstance(data.get("res"), dict):
            return data["res"]
        return data
    except Exception:  # noqa: BLE001
        return {}


def run_paddleocr_fallback(image_bgr, source_name, deadline=None):
    start = time.perf_counter()
    if deadline is not None and time.perf_counter() > deadline:
        return {"status": "skipped_budget", "source": source_name, "processing_time_seconds": 0,
                "line_count": 0, "lines": [], "candidates": []}
    engine = get_paddle_engine()
    if engine is None:
        return {"status": "unavailable", "source": source_name,
                "processing_time_seconds": round(time.perf_counter() - start, 2),
                "error": _paddle_init_error, "line_count": 0, "lines": [], "candidates": []}
    try:
        rgb = cv2.cvtColor(image_bgr, cv2.COLOR_BGR2RGB)
        output = engine.predict(rgb)
        lines, candidates = [], []
        for robj in output:
            payload = _paddle_payload(robj)
            texts = payload.get("rec_texts", [])
            scores = payload.get("rec_scores", [])
            scores = scores.tolist() if hasattr(scores, "tolist") else list(scores or [])
            for i, t in enumerate(texts):
                t = str(t).strip()
                if not t:
                    continue
                try:
                    score = round(float(scores[i]), 4) if i < len(scores) else None
                except Exception:  # noqa: BLE001
                    score = None
                lc = find_16_digit_candidates(t)
                for c in lc:
                    if c not in candidates:
                        candidates.append(c)
                lines.append({"text": t, "score": score, "nik_candidates": lc})
        joined = "\n".join(l["text"] for l in lines)
        for c in find_16_digit_candidates(joined):
            if c not in candidates:
                candidates.append(c)
        return {"status": "success", "source": source_name,
                "processing_time_seconds": round(time.perf_counter() - start, 2),
                "line_count": len(lines), "lines": lines, "candidates": candidates}
    except Exception as e:  # noqa: BLE001
        return {"status": "error", "source": source_name,
                "processing_time_seconds": round(time.perf_counter() - start, 2),
                "error": str(e), "line_count": 0, "lines": [], "candidates": []}


KNOWN_RELIGIONS = {"ISLAM": "ISLAM", "KRISTEN": "KRISTEN", "KATOLIK": "KATOLIK",
                   "HINDU": "HINDU", "BUDDHA": "BUDDHA", "BUDHA": "BUDDHA",
                   "KONGHUCU": "KONGHUCU", "KHONGHUCU": "KONGHUCU"}

AGAMA_ID_MAP = {"ISLAM": 1, "KRISTEN": 2, "KATOLIK": 3,
                "HINDU": 4, "BUDDHA": 5, "KONGHUCU": 6}


def agama_id_of(name):
    if not name:
        return None
    return AGAMA_ID_MAP.get(str(name).upper().strip())


def clean_ocr_value(value):
    if value is None:
        return None
    value = re.sub(r"[=\u2014_<>|]+", " ", str(value))
    value = re.sub(r"\s+", " ", value).strip(" :;.,-")
    return value or None


def normalize_name(value):
    value = clean_ocr_value(value)
    if not value:
        return None
    value = re.sub(r"[^A-Za-z\u00c0-\u00ff'`. -]", " ", value)
    value = re.sub(r"\s+", " ", value).strip(" .-")
    return value.upper() if len(value) >= 3 else None


def normalize_gender_text(value):
    if not value:
        return None
    upper = value.upper()
    if "PEREMPUAN" in upper:
        return "P"
    if "LAKI" in upper:
        return "L"
    return None


def gender_from_nik(nik):
    if not nik or not re.fullmatch(r"\d{16}", nik):
        return None
    try:
        return "P" if int(nik[6:8]) > 40 else "L"
    except ValueError:
        return None


def birth_fragment_from_nik(nik):
    if not nik or not re.fullmatch(r"\d{16}", nik):
        return None
    try:
        code, month, year = int(nik[6:8]), int(nik[8:10]), int(nik[10:12])
        day = code - 40 if code > 40 else code
        if not 1 <= day <= 31 or not 1 <= month <= 12:
            return None
        return f"{day:02d}-{month:02d}-{year:02d}"
    except ValueError:
        return None


def extract_birth_date(text):
    if not text:
        return None
    for pat in (r"(\d{2})\s*[-/:.]\s*(\d{2})\s*[-/:.]\s*(\d{4})",
                r"(\d{2})\s*[-/:.]\s*(\d{2})\s*[-/:.]\s*(\d{2})"):
        m = re.search(pat, text)
        if not m:
            continue
        try:
            d, mo = int(m.group(1)), int(m.group(2))
            if not 1 <= d <= 31 or not 1 <= mo <= 12:
                continue
        except ValueError:
            continue
        return f"{m.group(1)}-{m.group(2)}-{m.group(3)}"
    return None


def extract_ttl(text):
    tempat, tanggal = None, None
    if not text:
        return tempat, tanggal
    m = re.search(r"([A-ZÀ-ÿ'`. \-]{3,40})[,\s]+(\d{1,2}[-/.\s]\d{1,2}[-/.\s]\d{2,4})", text, re.I)
    if m:
        tempat = re.sub(r"(?i)^(.*?lahir.*?)[:\s]*", "", m.group(1)).strip(" ,:-") or None
        tanggal = norm_date_id(m.group(2))
    if not tanggal:
        for line in text.splitlines():
            toks = re.split(r"\s+", line.strip())
            for ti, tok in enumerate(toks):
                num = MONTHS_ID.get(tok.lower())
                if num and ti >= 1 and re.match(r"^\d{1,2}$", toks[ti - 1]):
                    dd = toks[ti - 1].zfill(2)
                    yy = toks[ti + 1] if ti + 1 < len(toks) and re.match(r"^\d{4}$", toks[ti + 1]) else None
                    if yy:
                        import datetime as _dt
                        if 1900 <= int(yy) <= _dt.date.today().year:
                            tanggal = f"{yy}-{num}-{dd}"
                            pre = " ".join(toks[:ti - 1]).strip(" ,:-")
                            pre = re.sub(r"(?i)^(.*?lahir.*?)[:\s]*", "", pre).strip(" ,:-")
                            if pre and not re.search(r"NIK|NAMA|ALAMAT|AGAMA|STATUS|PEKERJAAN", pre.upper()):
                                tempat = pre
                            break
            if tanggal:
                break
    if not tanggal:
        tanggal = norm_date_id(extract_birth_date(text) or "")
    return tempat, tanggal


def norm_date_id(s):
    import datetime as _dt
    raw = re.sub(r"[^\d/\-. ]", "", str(s or "")).strip()
    raw = re.sub(r"\s+", "", raw)
    compact = re.sub(r"\D", "", raw)
    cands = [raw]
    if len(compact) == 8:
        cands.append(compact[:2] + "-" + compact[2:4] + "-" + compact[4:])
    elif len(compact) == 6:
        cands.append(compact[:2] + "-" + compact[2:4] + "-19" + compact[4:])
    for cand in cands:
        m = re.match(r"(\d{1,2})[-/.](\d{1,2})[-/.](\d{2,4})$", cand)
        if not m:
            continue
        d, mo, y = m.groups()
        if len(y) == 2:
            y = ("20" if int(y) < 30 else "19") + y
        try:
            di, moi, yi = int(d), int(mo), int(y)
        except ValueError:
            continue
        if 41 <= di <= 71:
            di -= 40
        if not 1 <= di <= 31 or not 1 <= moi <= 12 or not 1900 <= yi <= _dt.date.today().year:
            continue
        return f"{yi}-{str(moi).zfill(2)}-{str(di).zfill(2)}"
    return None


def extract_religion(text):
    if not text:
        return None
    upper = text.upper()
    for token, norm in KNOWN_RELIGIONS.items():
        if re.search(rf"\b{re.escape(token)}\b", upper):
            return norm
    return None


def is_probable_name_line(line):
    if not line:
        return False
    cleaned = clean_ocr_value(line)
    if not cleaned:
        return False
    upper = cleaned.upper()
    if any(w in upper for w in ("PROVINSI", "KABUPATEN", "KOTA", "NIK", "ALAMAT", "AGAMA",
                                "KECAMATAN", "KELAMIN", "STATUS", "PEKERJAAN", "KEWARGANEGARAAN",
                                "BERLAKU", "LAHIR", "DARAH", "RT", "RW", "DESA", "KELURAHAN")):
        return False
    if re.search(r"\d", cleaned):
        return False
    if len(re.sub(r"[^A-Za-z\u00c0-\u00ff]", "", cleaned)) < 5:
        return False
    return len(re.findall(r"[A-Za-z\u00c0-\u00ff]{2,}", cleaned)) >= 2


def extract_fields_from_paddle(lines, nik=None):
    data = {"nama": None, "jenis_kelamin": None, "agama": None, "alamat": None,
            "tanggal_lahir_detected": None}
    conf = {k: None for k in ("nama", "jenis_kelamin", "agama", "alamat")}
    src = {k: None for k in ("nama", "jenis_kelamin", "agama", "alamat")}
    texts = [str(x.get("text", "")).strip() for x in lines]

    def score_at(i):
        return lines[i].get("score") if 0 <= i < len(lines) else None

    for i, raw in enumerate(texts):
        upper = raw.upper()
        if data["nama"] is None and re.search(r"\bNAMA\b", upper):
            inline = re.sub(r"(?i)^.*?\bNAMA\b\s*[:\-]?\s*", "", raw).strip()
            cand = normalize_name(inline)
            if not cand and i + 1 < len(texts):
                cand = normalize_name(texts[i + 1])
                if cand:
                    conf["nama"] = score_at(i + 1)
            elif cand:
                conf["nama"] = score_at(i)
            if cand:
                data["nama"], src["nama"] = cand, "paddleocr"
        if data["jenis_kelamin"] is None and ("JENIS KELAMIN" in upper or "KELAMIN" in upper):
            g = normalize_gender_text(raw)
            if not g and i + 1 < len(texts):
                g = normalize_gender_text(texts[i + 1])
                if g:
                    conf["jenis_kelamin"] = score_at(i + 1)
            elif g:
                conf["jenis_kelamin"] = score_at(i)
            if g:
                data["jenis_kelamin"], src["jenis_kelamin"] = g, "paddleocr"
        if data["agama"] is None and "AGAMA" in upper:
            rel = extract_religion(raw)
            if not rel and i + 1 < len(texts):
                rel = extract_religion(texts[i + 1])
                if rel:
                    conf["agama"] = score_at(i + 1)
            elif rel:
                conf["agama"] = score_at(i)
            if rel:
                data["agama"], src["agama"] = rel, "paddleocr"
        if data["alamat"] is None and re.search(r"\bALAMA[T|L]\b", upper):
            inline = re.sub(r"(?i)^.*?\bALAMA[T|L]\b\s*[:\-]?\s*", "", raw).strip()
            value = clean_ocr_value(inline)
            if not value or value.upper() in {"ALAMAT", "ALAMAL"}:
                if i + 1 < len(texts):
                    value = clean_ocr_value(texts[i + 1])
                    if value:
                        conf["alamat"] = score_at(i + 1)
            else:
                conf["alamat"] = score_at(i)
            if value:
                data["alamat"], src["alamat"] = value.upper(), "paddleocr"
    data["tanggal_lahir_detected"] = extract_birth_date("\n".join(texts))
    if data["jenis_kelamin"] is None:
        g = gender_from_nik(nik)
        if g:
            data["jenis_kelamin"], src["jenis_kelamin"] = g, "nik_structure"
    return {"data": data, "confidence": conf, "sources": src}


def extract_fields_from_tesseract(original_text, fallback_texts, nik=None):
    data = {"nama": None, "jenis_kelamin": None, "agama": None, "alamat": None,
            "tanggal_lahir_detected": None}
    conf = {k: None for k in ("nama", "jenis_kelamin", "agama", "alamat")}
    src = {k: None for k in ("nama", "jenis_kelamin", "agama", "alamat")}
    for idx, text_value in enumerate([original_text] + list(fallback_texts or [])):
        if not text_value:
            continue
        sname = "tesseract_original" if idx == 0 else "tesseract_perspective"
        raw_lines = [l.strip() for l in text_value.splitlines() if l.strip()]
        if data["nama"] is None:
            for i, line in enumerate(raw_lines):
                if re.search(r"\bNAMA\b", line.upper()):
                    inline = re.sub(r"(?i)^.*?\bNAMA\b\s*[:\-]?\s*", "", line).strip()
                    cand = normalize_name(inline)
                    if not cand and i + 1 < len(raw_lines):
                        cand = normalize_name(raw_lines[i + 1])
                    if cand:
                        data["nama"], src["nama"] = cand, sname
                        break
        if data["nama"] is None and nik:
            nidx = next((i for i, l in enumerate(raw_lines)
                         if nik in re.sub(r"\D", "", l)), None)
            if nidx is not None:
                for line in raw_lines[nidx + 1:nidx + 6]:
                    if is_probable_name_line(line):
                        cand = normalize_name(line)
                        if cand:
                            data["nama"], src["nama"] = cand, sname
                            break
        if data["jenis_kelamin"] is None:
            g = normalize_gender_text(text_value)
            if g:
                data["jenis_kelamin"], src["jenis_kelamin"] = g, sname
        if data["agama"] is None:
            for i, line in enumerate(raw_lines):
                if "AGAMA" in line.upper():
                    rel = extract_religion(line)
                    if not rel and i + 1 < len(raw_lines):
                        rel = extract_religion(raw_lines[i + 1])
                    if rel:
                        data["agama"], src["agama"] = rel, sname
                        break
        if data["alamat"] is None:
            for i, line in enumerate(raw_lines):
                if re.search(r"\bALAMA[TP]\b", line.upper()):
                    inline = re.sub(r"(?i)^.*?\bALAMA[TP]\b\s*[:\-]?\s*", "", line).strip()
                    value = clean_ocr_value(inline)
                    if not value and i + 1 < len(raw_lines):
                        value = clean_ocr_value(raw_lines[i + 1])
                    if value:
                        data["alamat"], src["alamat"] = value.upper(), sname
                        break
        if data["tanggal_lahir_detected"] is None:
            dv = extract_birth_date(text_value)
            if dv:
                data["tanggal_lahir_detected"] = dv
    if data["jenis_kelamin"] is None:
        g = gender_from_nik(nik)
        if g:
            data["jenis_kelamin"], src["jenis_kelamin"] = g, "nik_structure"
    return {"data": data, "confidence": conf, "sources": src}


def build_nik_validation(nik, detected_birth_date, detected_gender):
    if not nik:
        return {"structure_valid": False, "birth_date_match": None, "gender_match": None,
                "warnings": ["NIK belum berhasil dideteksi."]}
    warnings = []
    structure_valid = validate_nik_structure(nik)
    birth_match, nik_birth = None, birth_fragment_from_nik(nik)
    if detected_birth_date and nik_birth:
        parts = detected_birth_date.split("-")
        if len(parts) == 3:
            frag = f"{parts[0]}-{parts[1]}-{parts[2][-2:]}"
            birth_match = frag == nik_birth
            if birth_match is False:
                warnings.append("Tanggal lahir hasil OCR tidak konsisten dengan bagian tanggal lahir pada kandidat NIK.")
    gender_match, nik_gender = None, gender_from_nik(nik)
    if detected_gender and nik_gender:
        gender_match = detected_gender == nik_gender
        if gender_match is False:
            warnings.append("Jenis kelamin hasil OCR tidak konsisten dengan struktur kandidat NIK.")
    return {"structure_valid": structure_valid, "birth_date_match": birth_match,
            "gender_match": gender_match, "warnings": warnings}


_GENDER_LEGACY = {"L": "LAKI-LAKI", "P": "PEREMPUAN"}


def process_image_bytes(image_bytes, target="auto", debug=False):
    t0 = time.perf_counter()
    deadline = t0 + TOTAL_BUDGET
    target = (target or "auto").strip().lower()
    if target not in ("auto", "peserta_magang", "tamu"):
        raise ValueError("target harus auto/peserta_magang/tamu")
    if not image_bytes:
        raise ValueError("file kosong")
    if len(image_bytes) > MAX_IMAGE_SIZE:
        raise ValueError("Ukuran gambar maksimal 5 MB.")
    img = cv2.imdecode(np.frombuffer(image_bytes, np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        raise ValueError("Gambar tidak dapat dibaca.")
    h0, w0 = img.shape[:2]
    if min(h0, w0) < 240 or max(h0, w0) < 500:
        raise ValueError("Gambar KTP terlalu kecil/buram.")
    if max(h0, w0) > 2400:
        s = 2400 / max(h0, w0)
        img = cv2.resize(img, (int(w0 * s), int(h0 * s)), interpolation=cv2.INTER_AREA)
    if cv2.Laplacian(cv2.cvtColor(img, cv2.COLOR_BGR2GRAY), cv2.CV_64F).var() < 50:
        raise ValueError("Gambar KTP blur/goyang.")
    if not _HAS_TESS:
        raise RuntimeError("Tesseract belum tersedia: pip install pytesseract + install tesseract.exe")

    norm_orig = normalize_image_size(img.copy())
    card = detect_ktp_card(img)
    norm_warp = normalize_image_size(card["image"]) if card["detected"] else None

    general = run_general_ocr(norm_orig, "original", use_binary=False, deadline=deadline)
    orig_cands = []
    for r in general:
        for c in r.get("nik_candidates", []):
            if c not in orig_cands:
                orig_cands.append(c)
    persp_results = []
    if norm_warp is not None:
        persp_results = run_general_ocr(norm_warp, "perspective", use_binary=True, deadline=deadline)
        general = general + persp_results

    paddle_result = {"status": "not_needed", "source": None, "processing_time_seconds": 0,
                     "line_count": 0, "lines": [], "candidates": []}
    paddle_cands = []
    if not orig_cands and time.perf_counter() < deadline:
        paddle_result = run_paddleocr_fallback(norm_orig, "original", deadline=deadline)
        for c in paddle_result.get("candidates", []):
            if c not in paddle_cands:
                paddle_cands.append(c)
        if not paddle_cands and norm_warp is not None and time.perf_counter() < deadline:
            pp = run_paddleocr_fallback(norm_warp, "perspective", deadline=deadline)
            if pp.get("candidates"):
                paddle_result = pp
                for c in pp.get("candidates", []):
                    if c not in paddle_cands:
                        paddle_cands.append(c)
            else:
                paddle_result["perspective_attempt"] = pp

    if orig_cands:
        nik_cands, nik_source, ocr_engine = orig_cands, "tesseract_original_psm11", "tesseract"
    else:
        nik_cands = paddle_cands
        nik_source = "paddleocr_fallback" if paddle_cands else None
        ocr_engine = "paddleocr" if paddle_result.get("status") == "success" else "tesseract"

    if len(nik_cands) == 1:
        nik_status, selected = "single_candidate", nik_cands[0]
    elif len(nik_cands) > 1:
        nik_status, selected = "multiple_candidates", None
    else:
        nik_status, selected = "not_detected", None

    orig_text = next((r["text"] for r in general
                      if r.get("source") == "original" and r.get("status") == "success" and r.get("text")), "")
    persp_texts = [r["text"] for r in persp_results
                   if r.get("status") == "success" and r.get("text")]

    if paddle_result.get("status") == "success" and paddle_result.get("lines"):
        parsed = extract_fields_from_paddle(paddle_result["lines"], selected)
    else:
        parsed = extract_fields_from_tesseract(orig_text, persp_texts, selected)
    pdata = parsed["data"]

    need = {"peserta_magang": ("nama", "jenis_kelamin", "agama"),
            "tamu": ("nama", "alamat"), "auto": ()}[target]
    missing_before = [f for f in need if not pdata.get(f)]
    enriched, enrich_reason = False, None
    if missing_before and paddle_result.get("status") == "not_needed" and time.perf_counter() < deadline:
        paddle_result = run_paddleocr_fallback(norm_orig, "original", deadline=deadline)
        enriched, enrich_reason = True, "missing_target_fields"
        paddle_cands = []
        for c in paddle_result.get("candidates", []):
            if c not in paddle_cands:
                paddle_cands.append(c)
        if paddle_result.get("status") == "success" and paddle_result.get("lines"):
            pp = extract_fields_from_paddle(paddle_result["lines"], selected)
            for f in ("nama", "jenis_kelamin", "agama", "alamat", "tanggal_lahir_detected"):
                if not pdata.get(f) and pp["data"].get(f):
                    pdata[f] = pp["data"][f]
                    parsed["sources"][f] = pp["sources"].get(f)
                    parsed["confidence"][f] = pp["confidence"].get(f)

    pdata["nik"] = selected
    detected_birth = pdata.pop("tanggal_lahir_detected", None)
    tempat, tanggal = extract_ttl("\n".join([orig_text] + persp_texts))
    if tanggal is None and detected_birth:
        tanggal = norm_date_id(detected_birth)
    validation = build_nik_validation(selected, detected_birth, pdata.get("jenis_kelamin"))
    if parsed["sources"].get("jenis_kelamin") == "nik_structure":
        validation["gender_match"] = None

    cross = None
    if selected and orig_cands and paddle_cands:
        if len(paddle_cands) == 1:
            cross = paddle_cands[0] == selected
            if cross is False:
                validation["warnings"].append("Tesseract dan PaddleOCR menghasilkan kandidat NIK berbeda. Periksa manual.")
        else:
            cross = False
            validation["warnings"].append("PaddleOCR menghasilkan lebih dari satu kandidat NIK. Periksa manual.")
    validation["cross_engine_nik_match"] = cross
    explicit = validation.get("birth_date_match") is False or validation.get("gender_match") is False or cross is False
    validation["consistent"] = bool(validation.get("structure_valid") and not explicit)
    validation["safe_to_auto_accept"] = False

    conf = {"nik": None, "nama": parsed["confidence"].get("nama"),
            "jenis_kelamin": parsed["confidence"].get("jenis_kelamin"),
            "agama": parsed["confidence"].get("agama"),
            "alamat": parsed["confidence"].get("alamat")}
    fsrc = {"nik": nik_source, "nama": parsed["sources"].get("nama"),
            "jenis_kelamin": parsed["sources"].get("jenis_kelamin"),
            "agama": parsed["sources"].get("agama"),
            "alamat": parsed["sources"].get("alamat")}
    if selected and nik_source == "paddleocr_fallback":
        for line in paddle_result.get("lines", []):
            if selected in line.get("nik_candidates", []):
                conf["nik"] = line.get("score")
                break

    agama_id = agama_id_of(pdata.get("agama"))
    prefill = {
        "peserta_magang": {"nama": pdata.get("nama"), "nik": pdata.get("nik"),
                           "jenis_kelamin": pdata.get("jenis_kelamin"), "agama": pdata.get("agama"),
                           "agama_id": agama_id},
        "tamu": {"nama": pdata.get("nama"), "nik": pdata.get("nik"), "alamat": pdata.get("alamat")},
    }
    pm_req = ("nik", "nama", "jenis_kelamin", "agama")
    tm_req = ("nik", "nama", "alamat")
    pm_miss = [f for f in pm_req if not pdata.get(f)]
    tm_miss = [f for f in tm_req if not pdata.get(f)]
    validation_ok = bool(selected and validation.get("consistent"))
    total = round(time.perf_counter() - t0, 2)
    raw_lines = [l for l in (orig_text.splitlines() if orig_text else []) if l.strip()][:20]
    if not raw_lines and paddle_result.get("lines"):
        raw_lines = [l["text"] for l in paddle_result["lines"][:20]]

    resp = {
        "success": True, "ocr_engine": ocr_engine, "processing_time_seconds": total,
        "nik": {"status": nik_status, "candidate_source": nik_source,
                "requires_confirmation": True, "validation": validation},
        "data": {**pdata, "tempat_lahir": tempat, "tanggal_lahir": tanggal, "agama_id": agama_id},
        "confidence": conf, "field_sources": fsrc,
        "registration_prefill": prefill,
        "prefill_status": {
            "target": target,
            "peserta_magang": {"fields_complete": not pm_miss, "validation_ok": validation_ok,
                               "missing_fields": pm_miss},
            "tamu": {"fields_complete": not tm_miss, "validation_ok": validation_ok,
                     "missing_fields": tm_miss},
            "paddle_enrichment_used": enriched, "paddle_enrichment_reason": enrich_reason},
        "requires_confirmation": True, "raw_lines": raw_lines,
    }
    if debug:
        resp["debug"] = {
            "target": target, "card_detection": {"detected": card["detected"],
                                                 "method": card["method"], "corners": card["corners"]},
            "nik_candidates": {"tesseract_original": orig_cands, "paddleocr": paddle_cands},
            "detected_birth_date_for_validation": detected_birth,
            "paddleocr": paddle_result, "general_results": general,
        }
    return resp


def to_legacy(v6):
    d = (v6 or {}).get("data", {})
    nik = d.get("nik")
    jk = _GENDER_LEGACY.get(d.get("jenis_kelamin")) if d.get("jenis_kelamin") in ("L", "P") else d.get("jenis_kelamin")
    legacy = {
        "nik": nik, "nama_lengkap": d.get("nama"),
        "tempat_lahir": d.get("tempat_lahir"), "tanggal_lahir": d.get("tanggal_lahir"),
        "alamat": d.get("alamat"), "jenis_kelamin": jk, "agama": d.get("agama"),
        "agama_id": agama_id_of(d.get("agama")),
        "pekerjaan": None, "status_kawin": None, "rt": None, "rw": None,
        "engine": v6.get("ocr_engine", "tesseract"),
        "raw_lines": v6.get("raw_lines", []),
        "requires_confirmation": True,
        "nik_validation": v6.get("nik", {}).get("validation", {}),
    }
    fields = {}
    vc, vs = v6.get("confidence", {}), v6.get("field_sources", {})
    name_map = {"nik": "nik", "nama": "nama_lengkap", "jenis_kelamin": "jenis_kelamin",
                "agama": "agama", "alamat": "alamat"}
    for vk, lk in name_map.items():
        val = d.get(vk) if vk != "nik" else nik
        if vk == "jenis_kelamin":
            val = jk
        if val:
            try:
                c = float(vc.get(vk)) if vc.get(vk) is not None else 0.75
            except (TypeError, ValueError):
                c = 0.75
            fields[lk] = {"value": val, "confidence": round(c, 2), "source": vs.get(vk)}
    for k in ("tempat_lahir", "tanggal_lahir"):
        if legacy.get(k):
            fields[k] = {"value": legacy[k], "confidence": 0.6, "source": "tesseract_original"}
    legacy["fields"] = fields
    filled = sum(1 for k in ("nik", "nama_lengkap", "tanggal_lahir", "alamat") if legacy.get(k))
    legacy["confidence"] = round(min(0.95, 0.35 + 0.13 * filled), 2)
    legacy["fields_found"] = filled
    core = ("nik", "nama_lengkap", "tempat_lahir", "tanggal_lahir", "alamat")
    legacy["missing"] = [k for k in core if not legacy.get(k)]
    legacy["missing_extra"] = [k for k in ("jenis_kelamin", "agama", "pekerjaan",
                                           "status_kawin", "rt", "rw") if not legacy.get(k)]
    legacy["partial"] = len(legacy["missing"]) > 0
    return legacy
