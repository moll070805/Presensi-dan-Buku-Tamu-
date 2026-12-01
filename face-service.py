"""Face recognition + KTP OCR service: POST /extract -> {embedding: [...]}, POST /ocr-ktp -> {nik, nama, ...}.
Jalankan: pip install -r requirements.txt  (sekali saja)
Lalu: python face-service.py  (listen 127.0.0.1:5001)
Fallback: bila insightface/model belum ada, pakai embedding dummy agar API tetap jalan.
OCR: bila easyocr belum terinstall, /ocr-ktp balas 503 dengan pesan jelas.
Auto-scan: client memanggil /ocr-ktp tiap ~2 detik saat frame stabil; cooldown di sisi client.
"""
import os
import re

import cv2
import numpy as np
from flask import Flask, jsonify, request

try:
    from PIL import Image, ImageOps
    import io
    _HAS_PIL = True
except Exception:  # noqa: BLE001
    _HAS_PIL = False

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = 8 * 1024 * 1024

_model = None
_model_error = None
_ocr = None
_ocr_error = None


def get_model():
    global _model, _model_error
    if _model is not None or _model_error is not None:
        return _model
    try:
        from insightface.app import FaceAnalysis
        providers = ["CPUExecutionProvider"]
        fa = FaceAnalysis(name="buffalo_l", providers=providers)
        fa.prepare(ctx_id=0, det_size=(640, 640))
        _model = fa
    except Exception as e:  # noqa: BLE001 - fallback ke dummy agar service tetap hidup
        _model_error = str(e)
    return _model


def dummy_embedding(img):
    gray = cv2.resize(cv2.cvtColor(img, cv2.COLOR_BGR2GRAY), (16, 16))
    flat = gray.flatten().astype(np.float32)
    flat = (flat - flat.mean()) / (flat.std() + 1e-6)
    emb = np.tile(flat, 2)[:512].astype(float).tolist()
    norm = float(np.linalg.norm(emb)) or 1.0
    return [v / norm for v in emb]


@app.get("/")
def index():
    ocr_state = "easyocr" if _ocr is not None else ("unavailable" if _ocr_error is not None else "lazy")
    model_state = "insightface" if _model is not None else ("unavailable" if _model_error is not None else "lazy")
    return jsonify({"status": "ok", "service": "face-service", "model": model_state,
                    "ocr": ocr_state, "ocr_error": _ocr_error, "online": True})


@app.post("/extract")
def extract():
    if "image" not in request.files:
        return jsonify({"error": "field 'image' wajib diisi"}), 400
    data = request.files["image"].read()
    if not data:
        return jsonify({"error": "file kosong"}), 400
    img = cv2.imdecode(np.frombuffer(data, np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        return jsonify({"error": "file bukan gambar valid"}), 400

    model = get_model()
    if model is not None:
        faces = model.get(img)
        if not faces:
            return jsonify({"error": "wajah tidak terdeteksi"}), 422
        faces.sort(key=lambda f: (f.bbox[2] - f.bbox[0]) * (f.bbox[3] - f.bbox[1]), reverse=True)
        emb = faces[0].normed_embedding.astype(float).tolist()
        return jsonify({"embedding": emb, "model": "insightface"})

    return jsonify({"embedding": dummy_embedding(img), "model": "dummy", "warning": _model_error})


def get_ocr():
    global _ocr, _ocr_error
    if _ocr is not None or _ocr_error is not None:
        return _ocr
    try:
        import easyocr
        langs = os.environ.get("OCR_LANGS", "id,en").split(",")
        _ocr = easyocr.Reader([l.strip() for l in langs if l.strip()] or ["id", "en"], gpu=False)
    except Exception as e:  # noqa: BLE001
        _ocr_error = str(e)
    return _ocr


def preprocess_ktp(img):
    warped = warp_ktp(img)
    src = warped if warped is not None else img
    gray = cv2.cvtColor(src, cv2.COLOR_BGR2GRAY)
    gray = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8)).apply(gray)
    _, th = cv2.threshold(gray, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)
    h, w = gray.shape
    scale = 1600 / max(w, 1)
    if scale > 1.0:
        gray = cv2.resize(gray, (int(w * scale), int(h * scale)), interpolation=cv2.INTER_CUBIC)
        th = cv2.resize(th, (int(w * scale), int(h * scale)), interpolation=cv2.INTER_CUBIC)
    return gray, th


def upscale_to_width(img, target_w=1900, max_w=2400):
    h, w = img.shape[:2]
    if w >= target_w or w <= 0:
        return img
    scale = min(target_w / w, max_w / w)
    if scale <= 1.0:
        return img
    return cv2.resize(img, (int(w * scale), int(h * scale)), interpolation=cv2.INTER_CUBIC)


def sharpen(img):
    blur = cv2.GaussianBlur(img, (0, 0), 2.0)
    return cv2.addWeighted(img, 1.5, blur, -0.5, 0)


def preprocess_variants(img):
    warped = warp_ktp(img)
    src = warped if warped is not None else img
    src = upscale_to_width(src)
    gray = cv2.cvtColor(src, cv2.COLOR_BGR2GRAY)
    gray = cv2.bilateralFilter(gray, 5, 50, 50)
    clahe = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8)).apply(gray)
    sharp = sharpen(clahe)
    _, otsu = cv2.threshold(clahe, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)
    adapt = cv2.adaptiveThreshold(clahe, 255, cv2.ADAPTIVE_THRESH_GAUSSIAN_C,
                                  cv2.THRESH_BINARY, 31, 10)
    return [("clahe", clahe), ("sharp", sharp), ("otsu", otsu), ("adapt", adapt)]


def order_points(pts):
    rect = np.zeros((4, 2), dtype="float32")
    s = pts.sum(axis=1)
    rect[0] = pts[np.argmin(s)]
    rect[2] = pts[np.argmax(s)]
    diff = np.diff(pts, axis=1)
    rect[1] = pts[np.argmin(diff)]
    rect[3] = pts[np.argmax(diff)]
    return rect


def warp_ktp(img):
    try:
        h, w = img.shape[:2]
        small = cv2.resize(img, (640, int(640 * h / max(w, 1))))
        gray = cv2.cvtColor(small, cv2.COLOR_BGR2GRAY)
        gray = cv2.GaussianBlur(gray, (5, 5), 0)
        edges = cv2.Canny(gray, 60, 160)
        edges = cv2.dilate(edges, None, iterations=1)
        cnts, _ = cv2.findContours(edges, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
        cnts = sorted(cnts, key=cv2.contourArea, reverse=True)[:8]
        ratio_w = w / 640.0
        for c in cnts:
            area = cv2.contourArea(c)
            if area < 0.05 * (small.shape[0] * small.shape[1]):
                continue
            peri = cv2.arcLength(c, True)
            approx = cv2.approxPolyDP(c, 0.02 * peri, True)
            if len(approx) == 4:
                pts = (approx.reshape(4, 2).astype(np.float32)) * np.array([ratio_w, ratio_w], dtype=np.float32)
                rect = order_points(pts)
                (tl, tr, br, bl) = rect
                wA = float(np.linalg.norm(br - bl))
                wB = float(np.linalg.norm(tr - tl))
                hA = float(np.linalg.norm(tr - br))
                hB = float(np.linalg.norm(tl - bl))
                maxW = int(max(wA, wB))
                maxH = int(max(hA, hB))
                if maxW < 300 or maxH < 150:
                    continue
                ratio = maxW / max(maxH, 1)
                if not 1.35 <= ratio <= 1.80:
                    continue
                dst = np.array([[0, 0], [maxW - 1, 0], [maxW - 1, maxH - 1], [0, maxH - 1]], dtype="float32")
                M = cv2.getPerspectiveTransform(rect, dst)
                return cv2.warpPerspective(img, M, (maxW, maxH))
    except Exception as e:  # noqa: BLE001
        print(f"[ocr-ktp] warp gagal, pakai crop tengah: {e}")
    return None


MONTHS_ID = {"januari": "01", "februari": "02", "maret": "03", "april": "04", "mei": "05",
             "juni": "06", "juli": "07", "agustus": "08", "september": "09",
             "oktober": "10", "november": "11", "desember": "12"}


def norm_letters(s):
    t = (s or "").upper()
    for a, b in [("4", "A"), ("0", "O"), ("1", "I"), ("5", "S"), ("8", "B"), ("6", "G"), ("3", "E"), ("7", "T")]:
        t = t.replace(a, b)
    return t


LABELS = {
    "nama": ["NAMA", "NARNA", "NMA", "NM"],
    "nik": ["NIK", "NK", "K"],
    "tempat": ["TEMPAT", "TMPT", "TPAT", "TOMPAULAHIR", "TOMPA", "TEPAULD"],
    "lahir": ["LAHIR", "LAHR", "LANIR", "LAHIR"],
    "ttl": ["TTL", "TGL", "TL"],
    "alamat": ["ALAMAT", "ALAMT", "ALMT", "AAMAL", "AMAL", "AAMAT"],
    "jk": ["JENIS", "KELAMIN", "JNS"],
    "agama": ["AGAMA", "AGMA", "AGAM"],
    "pekerjaan": ["PEKERJAAN", "PEKERJA", "PKERJAAN", "PEKERJ"],
    "status_kawin": ["STATUS", "STTS", "PERKAWINAN"],
    "rt": ["RT"],
    "rw": ["RW"],
}


def clean_place(s):
    t = re.sub(r"^(.*?lahir.*?)[:\s]*", "", s or "", flags=re.I).strip(" ,:-")
    t = re.sub(r"\b\d[\d\s./\-]*$", "", t).strip(" ,:-")
    t = re.sub(r"^[^A-Za-z]+", "", t).strip()
    toks = [w for w in re.split(r"\s+", t) if w and re.search(r"[A-Za-z]{2,}", w)]
    return " ".join(toks[-3:]) if toks else t


def line_label(ln):
    nl = norm_letters(ln)
    for key, variants in LABELS.items():
        for v in variants:
            m = re.match(r"^\s*" + v + r"\b(.*)$", nl)
            if m:
                return key, ln[m.start(1):].strip()
    for key, variants in LABELS.items():
        for v in variants:
            mh = re.match(r"^\s*(\S+)\s*(.*)$", nl)
            if mh and label_word_fuzzy(mh.group(1), v):
                return key, ln[len(mh.group(1)):].strip()
    return None, ""


def month_num(tok):
    import difflib as _df
    t = norm_letters(tok)
    if t in MONTHS_ID:
        return MONTHS_ID[t]
    best, score = None, 0.0
    for name, num in MONTHS_ID.items():
        r = _df.SequenceMatcher(None, t, name.upper()).ratio()
        if r > score:
            score, best = r, num
    return best if score >= 0.8 and len(t) >= 4 else None


def norm_date(s):
    import datetime as _dt
    raw = fix_ocr_digits((s or "").strip())
    cands = [raw, re.sub(r"\s+", "", raw)]
    compact = re.sub(r"\D", "", raw)
    if len(compact) == 8:
        cands.append(compact[:2] + "-" + compact[2:4] + "-" + compact[4:])
    elif len(compact) == 6:
        cands.append(compact[:2] + "-" + compact[2:4] + "-" + compact[4:])
    for cand in cands:
        m = re.match(r"(\d{1,2})[-/.](\d{1,2})[-/.](\d{2,4})$", cand)
        if not m:
            continue
        d, mo, y = m.groups()
        if len(y) == 2:
            y = "20" + y if int(y) < 30 else "19" + y
        try:
            di, moi, yi = int(d), int(mo), int(y)
        except ValueError:
            continue
        if 41 <= di <= 71:
            di -= 40
        if not 1 <= di <= 31 or not 1 <= moi <= 12:
            continue
        if not 1900 <= yi <= _dt.date.today().year:
            continue
        return f"{yi}-{str(moi).zfill(2)}-{str(di).zfill(2)}"
    return None


def extract_ttl(ttl_raw):
    fixed = fix_ocr_digits(ttl_raw)
    m = re.search(r"(.+?)[,\s]+(\d{1,2}[-/.]\d{1,2}[-/.]\d{2,4})", fixed)
    if m:
        date_raw = m.group(2)
        tanggal = norm_date(date_raw)
        if tanggal:
            place = ttl_raw[:m.start(2)].strip(" ,:-")
            place = re.sub(r"^(.*?lahir.*?)[:\s]*", "", place, flags=re.I).strip(" ,:-")
            return (place or None), tanggal, 0.8
    for name, num in MONTHS_ID.items():
        m = re.search(r"(.+?)[,\s]+(\d{1,2})\s+" + name + r"\s+(\d{4})", ttl_raw, re.I)
        if m:
            place = m.group(1).strip(" ,")
            place = re.sub(r"^(.*?lahir.*?)[:\s]*", "", place, flags=re.I).strip(" ,:-")
            try:
                yi = int(m.group(3))
            except ValueError:
                continue
            import datetime as _dt
            if not 1900 <= yi <= _dt.date.today().year or not 1 <= int(m.group(2)) <= 31:
                continue
            return (place or None), f"{m.group(3)}-{num}-{m.group(2).zfill(2)}", 0.8
    return None, None, 0.0


def decode_image(data):
    if _HAS_PIL:
        try:
            pil = Image.open(io.BytesIO(data))
            pil = ImageOps.exif_transpose(pil)
            if pil.mode != "RGB":
                pil = pil.convert("RGB")
            arr = np.array(pil)
            bgr = cv2.cvtColor(arr, cv2.COLOR_RGB2BGR)
            if bgr is not None and bgr.size > 0:
                return bgr
        except Exception:
            pass
    return cv2.imdecode(np.frombuffer(data, np.uint8), cv2.IMREAD_COLOR)


def rotate_image(img, angle):
    if angle == 90:
        return cv2.rotate(img, cv2.ROTATE_90_CLOCKWISE)
    if angle == 180:
        return cv2.rotate(img, cv2.ROTATE_180)
    if angle == 270:
        return cv2.rotate(img, cv2.ROTATE_90_COUNTERCLOCKWISE)
    return img


def ocr_read(reader, src, fast=False):
    kwargs = dict(detail=1, paragraph=False)
    if not fast:
        kwargs.update(mag_ratio=1.5, text_threshold=0.35, low_text=0.3, link_threshold=0.35)
    try:
        return reader.readtext(src, **kwargs)
    except TypeError:
        return reader.readtext(src, detail=1, paragraph=False)


def collect_results(reader, variants, min_conf=0.25):
    out = []
    for vname, src in variants:
        for bbox, txt, conf in ocr_read(reader, src):
            t = (txt or "").strip()
            if not t or len(bbox) != 4:
                continue
            if float(conf) < min_conf:
                continue
            if len(t) < 2:
                continue
            x_center = sum([p[0] for p in bbox]) / 4
            y_center = sum([p[1] for p in bbox]) / 4
            w_box = max(abs(bbox[1][0] - bbox[0][0]), 1)
            h_box = max(abs(bbox[2][1] - bbox[0][1]), 1)
            if w_box < 8 or h_box < 8:
                continue
            out.append((x_center, y_center, t, float(conf), vname))
    return out


def dedup_spatial(raw_results, dx=30, dy=20):
    deduped = []
    for x, y, t, c, v in sorted(raw_results, key=lambda r: -r[3]):
        key = t.strip().upper()
        if any(t2.strip().upper() == key and abs(x - x2) < dx and abs(y - y2) < dy
               for x2, y2, t2, c2, v2 in deduped):
            continue
        deduped.append((x, y, t, c, v))
    return deduped


def parse_from_results(raw_results, img_h):
    deduped = dedup_spatial(raw_results)
    final_items = [(x, y, t, c) for x, y, t, c, _ in deduped]
    uniq, scores = group_rows(final_items, img_h=img_h)
    parsed = parse_ktp(uniq)
    if scores:
        parsed["ocr_confidence"] = round(sum(scores) / len(scores), 3)
    parsed["raw_lines"] = uniq[:40]
    return parsed, uniq


def quick_text_score(reader, img):
    try:
        small = upscale_to_width(img, target_w=1000, max_w=1200)
        gray = cv2.cvtColor(small, cv2.COLOR_BGR2GRAY)
        res = ocr_read(reader, gray, fast=True)
        return sum(len((t or "").strip()) for _, t, _ in res)
    except Exception:
        return 0


def group_rows(items, y_tol=None, img_h=None):
    if y_tol is None:
        ys = sorted(y for _, y, _, _ in items)
        gaps = [b - a for a, b in zip(ys, ys[1:]) if b - a > 1.0]
        med = sorted(gaps)[len(gaps) // 2] if gaps else 24.0
        span = (max(ys) - min(ys)) if len(ys) > 1 else (img_h or 600)
        rows_est = max(len(ys), 12)
        y_tol = max(8.0, min(48.0, med * 0.7, span / max(rows_est, 1) * 1.4))
    rows = []
    for x, y, txt, conf in sorted(items, key=lambda r: (r[1], r[0])):
        placed = False
        for row in rows:
            if abs(row["y"] - y) <= y_tol:
                row["items"].append((x, txt, conf))
                row["y"] = (row["y"] * row["n"] + y) / (row["n"] + 1)
                row["n"] += 1
                placed = True
                break
        if not placed:
            rows.append({"y": y, "n": 1, "items": [(x, txt, conf)]})
    rows.sort(key=lambda r: r["y"])
    lines, confs = [], []
    for row in rows:
        parts = [t for _, t, _ in sorted(row["items"], key=lambda p: p[0])]
        cs = [c for _, _, c in row["items"]]
        lines.append(" ".join(parts).strip())
        confs.append(sum(cs) / len(cs) if cs else 0.0)
    return lines, confs


def fix_ocr_digits(s):
    t = (s or "").upper()
    for a, b in [("O", "0"), ("D", "0"), ("Q", "0"), ("C", "0"), ("U", "0"),
                 ("I", "1"), ("L", "1"), ("|", "1"), ("J", "1"), ("T", "7"),
                 ("B", "8"), ("E", "8"), ("S", "5"), ("A", "4"), ("G", "6"), ("Z", "2")]:
        t = t.replace(a, b)
    return t


def fix_nik_chars(s):
    t = (s or "").upper()
    for a, b in [("O", "0"), ("D", "0"), ("Q", "0"), ("I", "1"), ("L", "1"), ("|", "1"),
                 ("B", "8"), ("S", "5"), ("A", "4"), ("G", "6"), ("Z", "2"), (" ", ""),
                 (".", ""), (",", ""), ("-", ""), ("_", ""), ("#", ""), (":", "")]:
        t = t.replace(a, b)
    return re.sub(r"\D", "", t)


NON_NAME_KEYWORDS = ["NIK", "TEMPAT", "LAHIR", "ALAMAT", "AGAMA", "STATUS", "PEKERJAAN", "WARGA",
    "BERLAKU", "PROVINSI", "KOTA", "KABUPATEN", "KECAMATAN", "KELURAHAN", "DESA", "RT", "RW", "GOL",
    "DARAH", "JENIS", "KELAMIN", "REPUBLIK", "INDONESIA", "KTP", "KARTU TANDA", "PENDUDUK",
    "PERKAWINAN", "BELUM", "CERAI", "MATI", "HIDUP", "KAWIN", "WNI", "WIRASWASTA",
    "KARYAWAN", "PELAJAR", "MAHASISWA", "BLOK", "NOMOR", "SEKOLAH", "TANI", "DAGANG",
    "TNI", "POLRI", "PNS", "TIDAK", "LAKI", "PEREMPUAN", "GOLDAR", "O-", "A-", "B-", "AB-",
    "PROV", "KAB", "KEC", "KEL", "DUSUN", "DUSM", "JL", "JALAN", "GG", "GANG", "LORONG",
    "SEUMUR", "HIDUP", "SEUMURHIDUP"]

HEADER_PATTERNS = ["PROVINSI", "KABUPATEN", "KOTA", "REPUBLIK INDONESIA", "KARTU TANDA PENDUDUK"]


def fuzzy_contains(text, keyword, max_dist=1):
    t = text.upper()
    k = keyword.upper()
    if k in t:
        return True
    for i in range(len(t) - len(k) + 1):
        sub = t[i:i + len(k)]
        dist = sum(1 for a, b in zip(sub, k) if a != b)
        if dist <= max_dist:
            return True
    return False


WILAYAH_HEAD = ["RT", "RW", "KEL", "DESA", "KEC", "KOTA", "KABUPATEN", "PROVINSI", "KODE POS", "DUSUN"]


def is_wilayah_line(s):
    if ":" not in s:
        return False
    return any(k in s.split(":", 1)[0].upper() for k in WILAYAH_HEAD)


def label_word_fuzzy(word, label, max_dist=None):
    w, lab = norm_letters(word), label.upper()
    if w == lab:
        return True
    if max_dist is None:
        max_dist = 2 if lab in ("NAMA", "NIK") else 1
    if abs(len(w) - len(lab)) <= 1 and sum(1 for a, b in zip(w, lab) if a != b) + abs(len(w) - len(lab)) <= max_dist:
        return True
    return False


def merge_fragments(lines):
    out = []
    for ln in lines:
        s = (ln or "").strip()
        if not s:
            continue
        if is_wilayah_line(s):
            out.append(s)
            continue
        key, _ = line_label(s)
        if key is None and ":" in s:
            head = norm_letters(s.split(":", 1)[0]).strip()
            first = head.split()[0] if head.split() else ""
            for lab in ["NAMA", "ALAMAT", "NIK", "LAHIR", "TEMPAT", "TTL", "AGAMA", "STATUS", "PEKERJAAN"]:
                if label_word_fuzzy(first, lab):
                    key = "label"
                    break
        is_frag = re.match(r"^[\s:;|\-l]+", s) or (key is None and len(s) < 18 and out)
        if is_frag and out:
            out[-1] = (out[-1] + " " + s).strip()
        else:
            out.append(s)
    return out


def parse_ktp(lines):
    lines = merge_fragments(lines)
    text = "\n".join(lines)
    up = text.upper()
    fields = {}

    def add(key, value, conf):
        if value:
            fields[key] = {"value": value, "confidence": round(conf, 2)}

    def strip_nik_label(ln):
        t = re.sub(r"(?i)^[\s#]*\b(NIK|NARNA|NAMA|NMA|NM|NK)\b\s*[:\-]?", "", ln).strip()
        t = re.sub(r"^#K\s*[:\-]?", "", t).strip()
        t = re.sub(r"^[^0-9OILBSDAQZ|#.,\-_ ]+", "", t)
        return t

    def valid_nik_window(w):
        if len(w) != 16 or not w.isdigit():
            return False
        try:
            dd, mm = int(w[6:8]), int(w[8:10])
        except ValueError:
            return False
        return (1 <= dd <= 31 or 41 <= dd <= 71) and 1 <= mm <= 12

    def pick_window(digits):
        wins = [digits[i:i + 16] for i in range(len(digits) - 15)]
        for w in wins:
            if valid_nik_window(w):
                return w
        return None

    def nik_anchor_idx():
        for i, ln in enumerate(lines):
            u = norm_letters(ln)
            head = u.split(":")[0].split()
            first = head[0] if head else ""
            if "NIK" in u or first in ("#K", "NK", "K") or label_word_fuzzy(first, "NIK"):
                return i
        return -1

    def nik_groups(ln):
        out = []
        for tok in re.split(r"\s+", strip_nik_label(ln)):
            t = tok.strip()
            if not t:
                continue
            digits = sum(1 for ch in t if ch.isdigit())
            if digits < max(5, int(len(t) * 0.6)):
                continue
            c = fix_nik_chars(t)
            if c:
                out.append(c)
        return out

    nik = None
    nik_conf = 0.9
    ai = nik_anchor_idx()
    if ai >= 0:
        runs = []
        for li, ln in enumerate(lines[ai:ai + 3]):
            for g in nik_groups(ln):
                if re.search(r"\d{5,}", g):
                    runs.append((g, li))
        for g, _ in runs:
            if len(g) >= 16:
                w = pick_window(g)
                if w:
                    nik = w
                    break
        if not nik:
            for (a, la_li), (b, lb_li) in zip(runs, runs[1:]):
                if la_li == lb_li:
                    continue
                la, lb = len(a), len(b)
                if la == 14 or lb == 14 or la >= 16 or lb >= 16:
                    continue
                if la < 16 and lb < 16 and 16 <= la + lb <= 20 and la >= 8 and lb >= 8:
                    w = pick_window(a + b)
                    if w:
                        nik = w
                        nik_conf = 0.6
                        break
    if not nik:
        for ln in lines:
            nospace = ln.replace(" ", "")
            m = re.search(r"(?<!\d)\d{16}(?!\d)", nospace)
            if m and valid_nik_window(m.group(0)):
                nik = m.group(0)
                break
    if not nik:
        for ln in lines:
            if "NIK" not in norm_letters(ln):
                continue
            m = re.search(r"NIK[^\S]*([0-9OILBSDAQZ|#.,\-_ \t]{16,30})", norm_letters(ln))
            if m:
                digits = fix_nik_chars(m.group(1))
                if len(digits) >= 16:
                    w = pick_window(digits)
                    if w:
                        nik = w
                        break
    add("nik", nik, 0.9 if nik else 0.0)

    def get_val_after_colon(keys):
        for ln in lines:
            u = ln.upper()
            if any(k in u or fuzzy_contains(u, k) for k in keys):
                if ":" in ln:
                    return ln.split(":", 1)[1].strip()
                # Jika tidak ada titik dua tapi kata kuncinya ada di awal
                for k in keys:
                    if u.startswith(k) or fuzzy_contains(u[:len(k)+2], k):
                        val = re.sub(r"^(.*?%s.*?)[\s]*" % k, "", ln, flags=re.I).strip(" :-")
                        if val:
                            return val
        return ""

    nama, nama_conf = None, 0.0
    for ln in lines:
        key, val = line_label(ln)
        if key != "nama":
            head = norm_letters(ln.split(":", 1)[0]).strip() if ":" in ln else ""
            first = head.split()[0] if head.split() else ""
            if not (":" in ln and label_word_fuzzy(first, "NAMA")):
                continue
            val = ln.split(":", 1)[1] if ":" in ln else ln[len(first):]
        val = re.sub(r"^[\s:;|\-l]+", "", val).strip()
        if val and not any(h in norm_letters(val) for h in HEADER_PATTERNS):
            nama, nama_conf = re.sub(r"\s{2,}", " ", val).strip(), 0.9
            break
    if not nama:
        nik_idx = next((i for i, ln in enumerate(lines)
                        if "NIK" in norm_letters(ln) or re.search(r"\b\d{12,16}\b", fix_ocr_digits(ln.replace(" ", "")))), -1)
        search_lines = lines[nik_idx + 1:] if nik_idx >= 0 else lines
        best, best_score = None, -1.0
        for pos, ln in enumerate(search_lines[:8]):
            cand = ln.split(":", 1)[1] if ":" in ln and not line_label(ln)[0] else ln
            u = norm_letters(cand).strip().strip(" :-")
            if not u or any(h in u for h in HEADER_PATTERNS):
                continue
            words = [w for w in re.split(r"\s+", u) if w]
            if len(words) < 2 or any(k in u for k in NON_NAME_KEYWORDS):
                continue
            if not re.search(r"[A-Z]{3,}", u) or re.search(r"\d", cand):
                continue
            if re.search(r"\b(RT|RW|JL|GG|DUSUN|KEL|DESA|KEC|KOTA|KAB)\b", u):
                continue
            score = (2 if pos <= 2 else 0) + min(len(words), 4) - (0.5 if len(cand) > 40 else 0)
            if score > best_score:
                best, best_score = cand.strip().strip(" :-"), score
        if best:
            nama, nama_conf = re.sub(r"\s{2,}", " ", best).strip(), 0.7
    add("nama_lengkap", nama or None, nama_conf)

    ttl_raw = ""
    for ln in lines:
        key, val = line_label(ln)
        if key in ("tempat", "lahir", "ttl"):
            val = re.sub(r"^[\s:;|\-l]+", "", val).strip()
            if val:
                ttl_raw = (ttl_raw + " " + val).strip() if ttl_raw else val
    ttl_raw = ttl_raw.strip(" :-")
    tempat_lahir, tanggal_lahir, ttl_conf = extract_ttl(ttl_raw or "")
    if not tanggal_lahir:
        for ln in lines:
            u = norm_letters(ln)
            if any(h in u for h in HEADER_PATTERNS) or "NIK" in u:
                continue
            if "SEUMUR" in u and "HIDUP" in u:
                tempat_lahir = tempat_lahir or None
            fixed = fix_ocr_digits(ln)
            m = re.search(r"(\d{1,2}[-/.\s]\d{1,2}[-/.\s]\d{2,4})", fixed)
            if not m:
                m = re.search(r"(\d{6,8})", fixed)
            if m:
                tanggal = norm_date(m.group(1))
                if tanggal:
                    tanggal_lahir = tanggal
                    pre = ln[:m.start()].strip(" ,:-")
                    _, pv = line_label(pre)
                    pre_clean = clean_place(pv or pre)
                    if pre_clean and not any(k in norm_letters(pre_clean) for k in NON_NAME_KEYWORDS):
                        tempat_lahir = pre_clean
                    ttl_conf = 0.55
                    break
            toks = re.split(r"\s+", ln.strip())
            for ti, tok in enumerate(toks):
                num = month_num(tok)
                if num and ti >= 1 and re.match(r"^\d{1,2}$", fix_ocr_digits(toks[ti - 1])):
                    dd = fix_ocr_digits(toks[ti - 1])
                    yy = fix_ocr_digits(toks[ti + 1]) if ti + 1 < len(toks) and re.match(r"^\d{4}$", fix_ocr_digits(toks[ti + 1])) else None
                    if yy:
                        import datetime as _dt
                        if 1900 <= int(yy) <= _dt.date.today().year and 1 <= int(dd) <= 31:
                            tanggal_lahir = f"{yy}-{num}-{dd.zfill(2)}"
                            pre = " ".join(toks[:ti - 1]).strip(" ,:-")
                            _, pv = line_label(pre)
                            pre_clean = (pv or pre).strip(" ,:-")
                            if pre_clean and not any(k in norm_letters(pre_clean) for k in NON_NAME_KEYWORDS):
                                tempat_lahir = pre_clean
                            ttl_conf = 0.55
                            break
            if tanggal_lahir:
                break
    add("tempat_lahir", tempat_lahir or None, ttl_conf)
    add("tanggal_lahir", tanggal_lahir, ttl_conf)

    alamat_raw = ""
    for ln in lines:
        key, val = line_label(ln)
        if key == "alamat":
            val = re.sub(r"^[\s:;|\-l]+", "", val).strip()
            if val:
                alamat_raw = (alamat_raw + " " + val).strip() if alamat_raw else val
    alamat = alamat_raw.strip(" :-") if alamat_raw else ""
    addr_idx = next((i for i, ln in enumerate(lines) if line_label(ln)[0] == "alamat"), -1)
    if addr_idx >= 0 and len(lines) > 1:
        extra = []
        for ln in lines[addr_idx + 1:addr_idx + 6]:
            u = ln.upper()
            if any(k in u for k in ["AGAMA", "STATUS", "PEKERJAAN", "WARGA", "BERLAKU", "GOL", "DARAH", "JENIS KELAMIN", "KEWARGANEGARAAN"]):
                break
            if not ln.strip():
                continue
            if ":" in ln:
                head = ln.split(":", 1)[0].upper()
                if any(k in head for k in ["RT", "RW", "KEL", "DESA", "KEC", "KOTA", "KABUPATEN", "PROVINSI", "KODE POS", "DUSUN"]):
                    extra.append(ln.split(":", 1)[1].strip() or ln.strip())
                    continue
                break
            extra.append(ln.strip())
        if extra:
            alamat = (alamat + " " + " ".join(extra)).strip()
    if not alamat:
        for ln in lines:
            u = norm_letters(ln)
            if any(h in u for h in HEADER_PATTERNS) or "NIK" in u:
                continue
            if re.search(r"\b(DUSUN|DUSM|JL|JALAN|GG|GANG|RT|RW|DESA|KEL)\b", u):
                cand = ln.split(":", 1)[1].strip() if ":" in ln and line_label(ln)[0] is None else ln.strip()
                cand = re.sub(r"^[\s:;|\-l]+", "", cand).strip()
                if cand and len(cand) >= 4 and not any(k in u for k in ["AGAMA", "STATUS", "PEKERJAAN", "WARGA", "BERLAKU"]):
                    alamat = cand
                    break
    alamat = re.sub(r"\s{2,}", " ", alamat).strip()
    add("alamat", alamat or None, 0.65 if alamat else 0.0)

    jk, jk_conf = None, 0.0
    for ln in lines:
        u = norm_letters(ln)
        if re.search(r"PEREMPUAN|PREMPUAN|PRMPUAN", u):
            jk, jk_conf = "PEREMPUAN", 0.8
            break
        if re.search(r"\bLAKI", u) and any(k in u for k in ["JENIS", "KELAMIN", "LAKI"]):
            jk, jk_conf = "LAKI-LAKI", 0.8
            break
    if not jk:
        for ln in lines:
            key, val = line_label(ln)
            if key == "jk":
                v = re.sub(r"^[\s:;|\-l]+", "", val).strip().upper()
                if "LAKI" in v:
                    jk, jk_conf = "LAKI-LAKI", 0.7
                    break
                if "PEREMPUAN" in v or "PRMPUAN" in v:
                    jk, jk_conf = "PEREMPUAN", 0.7
                    break
    add("jenis_kelamin", jk, jk_conf)

    agama, agama_conf = None, 0.0
    for ln in lines:
        key, val = line_label(ln)
        if key == "agama":
            v = re.sub(r"^[\s:;|\-l]+", "", val).strip().upper()
            v = re.sub(r"\s{2,}", " ", v)
            if v and len(v) <= 30 and not any(h in norm_letters(v) for h in HEADER_PATTERNS):
                agama, agama_conf = v.title() if v.isupper() else v, 0.75
                break
    add("agama", agama, agama_conf)

    pekerjaan, pek_conf = None, 0.0
    for ln in lines:
        key, val = line_label(ln)
        if key == "pekerjaan":
            v = re.sub(r"^[\s:;|\-l]+", "", val).strip()
            v = re.sub(r"\s{2,}", " ", v).strip(" ,:-")
            if v and len(v) >= 3 and not any(h in norm_letters(v) for h in HEADER_PATTERNS):
                pekerjaan, pek_conf = v, 0.7
                break
    add("pekerjaan", pekerjaan, pek_conf)

    status_kawin, sk_conf = None, 0.0
    for ln in lines:
        key, val = line_label(ln)
        if key == "status_kawin":
            v = re.sub(r"^[\s:;|\-l]+", "", val).strip().upper()
            if ":" in v:
                v = v.rsplit(":", 1)[1].strip()
            v = re.sub(r"^(STATUS|STTS|PERKAWINAN)\s*", "", v).strip(" ,:-")
            v = re.sub(r"\s{2,}", " ", v).strip(" ,:-")
            if v:
                status_kawin, sk_conf = v, 0.7
                break
    add("status_kawin", status_kawin, sk_conf)

    rt, rw = None, None
    for ln in lines:
        m = re.search(r"RT\s*/\s*RW\s*[:\-]?\s*(\d{1,3})\s*/\s*(\d{1,3})", ln, re.I)
        if not m:
            m = re.search(r"RT\s*[:/]?\s*(\d{1,3})\s*[/,\s]+RW\s*[:/]?\s*(\d{1,3})", ln, re.I)
        if m:
            a, b = m.group(1), m.group(2)
            rt, rw = (a.zfill(3) if len(a) < 3 else a), (b.zfill(3) if len(b) < 3 else b)
            break
    if not rt:
        for ln in lines:
            key, val = line_label(ln)
            if key == "rt":
                m = re.search(r"(\d{1,3})", val)
                if m:
                    rt = m.group(1)
            if key == "rw":
                m = re.search(r"(\d{1,3})", val)
                if m:
                    rw = m.group(1)
    add("rt", rt, 0.7 if rt else 0.0)
    add("rw", rw, 0.7 if rw else 0.0)

    vals = {k: v["value"] for k, v in fields.items()}
    out = {"nik": vals.get("nik"), "nama_lengkap": vals.get("nama_lengkap"),
           "tempat_lahir": vals.get("tempat_lahir"), "tanggal_lahir": vals.get("tanggal_lahir"),
           "alamat": vals.get("alamat"), "jenis_kelamin": vals.get("jenis_kelamin"),
           "agama": vals.get("agama"), "pekerjaan": vals.get("pekerjaan"),
           "status_kawin": vals.get("status_kawin"), "rt": vals.get("rt"), "rw": vals.get("rw"),
           "fields": fields}
    filled = sum(1 for v in [out["nik"], out["nama_lengkap"], out["tanggal_lahir"], out["alamat"]] if v)
    out["confidence"] = round(min(0.95, 0.35 + 0.13 * filled), 2)
    out["fields_found"] = filled
    return out


@app.post("/ocr-ktp")
def ocr_ktp():
    if "image" not in request.files:
        return jsonify({"error": "field 'image' wajib diisi"}), 400
    data = request.files["image"].read()
    if not data:
        return jsonify({"error": "file kosong"}), 400
    img = decode_image(data)
    if img is None:
        return jsonify({"error": "file bukan gambar valid"}), 400

    reader = get_ocr()
    if reader is None:
        print(f"[ocr-ktp] 503 easyocr belum tersedia: {_ocr_error}")
        return jsonify({"error": "mesin OCR belum tersedia. Install: pip install -r requirements.txt", "detail": _ocr_error}), 503

    try:
        h0, w0 = img.shape[:2]
        if min(h0, w0) < 240 or max(h0, w0) < 500:
            return jsonify({"error": "Gambar KTP terlalu kecil/buram. Dekatkan KTP agar memenuhi kotak panduan lalu ulangi.", "raw_lines": []}), 422
        if max(h0, w0) > 2400:
            scale0 = 2400 / max(h0, w0)
            img = cv2.resize(img, (int(w0 * scale0), int(h0 * scale0)), interpolation=cv2.INTER_AREA)
        gray_check = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
        if cv2.Laplacian(gray_check, cv2.CV_64F).var() < 50:
            return jsonify({"error": "Gambar KTP blur/goyang. Tahan KTP diam 2 detik dalam kotak lalu ulangi.", "raw_lines": []}), 422
        # Pilih orientasi terbaik (0/90/180/270) via skor teks cepat
        candidates = [(0, img)]
        base_score = quick_text_score(reader, img)
        best_angle, best_img, best_score = 0, img, base_score
        for angle in (90, 180, 270):
            rot = rotate_image(img, angle)
            sc = quick_text_score(reader, rot)
            candidates.append((angle, rot))
            if sc > best_score:
                best_angle, best_img, best_score = angle, rot, sc
        print(f"[ocr-ktp] orientasi={best_angle} skor={best_score}")
        variants = preprocess_variants(best_img)
        raw_results = collect_results(reader, variants)
        img_h = variants[0][1].shape[0] if variants else None
        parsed, uniq = parse_from_results(raw_results, img_h)
        # Bila hasil lemah (<2 field), coba 1 rotasi runner-up sebagai fallback
        if parsed.get("fields_found", 0) < 2:
            runner = sorted(((a, im) for a, im in candidates if a != best_angle),
                            key=lambda p: quick_text_score(reader, p[1]), reverse=True)
            if runner:
                angle2, img2 = runner[0]
                raw2 = collect_results(reader, preprocess_variants(img2))
                parsed2, uniq2 = parse_from_results(raw2, img_h)
                if parsed2.get("fields_found", 0) > parsed.get("fields_found", 0):
                    print(f"[ocr-ktp] fallback rotasi {angle2}: {parsed.get('fields_found')} -> {parsed2.get('fields_found')}")
                    parsed, uniq = parsed2, uniq2
        print(f"[ocr-ktp] fields={parsed.get('fields_found')} nik={'ada' if parsed.get('nik') else 'kosong'} baris={len(uniq)}")
        if not any([parsed["nik"], parsed["nama_lengkap"], parsed["tanggal_lahir"], parsed["alamat"]]):
            return jsonify({"error": "teks KTP tidak terbaca. Paskan KTP dalam kotak panduan, lurus & terang.", "raw_lines": uniq[:20]}), 422
        return jsonify(parsed)
    except Exception as e:  # noqa: BLE001
        print(f"[ocr-ktp] 500 {e}")
        return jsonify({"error": f"OCR gagal: {e}"}), 500


if __name__ == "__main__":
    from waitress import serve

    port = int(os.environ.get("FACE_PORT", "5001"))
    print(f"face-service jalan di http://127.0.0.1:{port} (model: insightface bila tersedia, dummy bila belum)")
    serve(app, host="127.0.0.1", port=port)
