"""Worker CCTV lengkap: RTSP DS-2CD2063G0-I -> YOLO orang + tracker IoU ringan
-> crop orang -> POST /camera/sighting (Laravel kenali via face-service /extract).

Fallback: bila ultralytics/YOLO belum terinstall, kirim frame utuh tiap INTERVAL
(perilaku tahap-1 lama) agar monitoring tetap jalan.

Env: CCTV_RTSP_URL, LARAVEL_URL=http://127.0.0.1:8000/api, HIK_EVENT_SECRET,
     CCTV_ID=cctv, CCTV_INTERVAL=5, YOLO_MODEL=yolo11n.pt,
     DETECT_SECONDS=1.0, RESEND_SECONDS=15, PERSON_CONF=0.45
"""
import os
import time
from datetime import datetime

import cv2
import requests

RTSP = os.environ.get("CCTV_RTSP_URL", "")
LARAVEL = os.environ.get("LARAVEL_URL", "http://127.0.0.1:8000/api").rstrip("/")
SECRET = os.environ.get("HIK_EVENT_SECRET", "")
CAM_ID = os.environ.get("CCTV_ID", "cctv")
INTERVAL = int(os.environ.get("CCTV_INTERVAL", "5") or 5)
YOLO_MODEL = os.environ.get("YOLO_MODEL", "yolo11n.pt")
DETECT_SECONDS = float(os.environ.get("DETECT_SECONDS", "1.0") or 1.0)
RESEND_SECONDS = int(os.environ.get("RESEND_SECONDS", "15") or 15)
PERSON_CONF = float(os.environ.get("PERSON_CONF", "0.45") or 0.45)


def send_crop(jpg_bytes, occurred=None):
    files = {"foto": ("cctv.jpg", jpg_bytes, "image/jpeg")}
    data = {"camera_id": CAM_ID}
    if occurred:
        data["occurred_at"] = occurred
    headers = {}
    if SECRET:
        headers["X-Hik-Secret"] = SECRET
    r = requests.post(f"{LARAVEL}/camera/sighting", files=files, data=data, headers=headers, timeout=30)
    print(f"[cctv] {r.status_code} {r.text[:200]}")


def _iou(a, b):
    ax1, ay1, ax2, ay2 = a
    bx1, by1, bx2, by2 = b
    ix1, iy1 = max(ax1, bx1), max(ay1, by1)
    ix2, iy2 = min(ax2, bx2), min(ay2, by2)
    iw, ih = max(0, ix2 - ix1), max(0, iy2 - iy1)
    inter = iw * ih
    if inter <= 0:
        return 0.0
    ua = (ax2 - ax1) * (ay2 - ay1) + (bx2 - bx1) * (by2 - by1) - inter
    return inter / ua if ua > 0 else 0.0


class IoUTracker:
    """Tracker greedy IoU ala ByteTrack-lite: ID stabil antar frame tanpa dep tambahan."""

    def __init__(self, iou_min=0.3, max_miss=5):
        self.tracks = {}
        self.next_id = 1
        self.iou_min = iou_min
        self.max_miss = max_miss

    def update(self, boxes):
        assigned = {}
        used = set()
        for tid in list(self.tracks):
            best, best_iou = None, self.iou_min
            for i, b in enumerate(boxes):
                if i in used:
                    continue
                v = _iou(self.tracks[tid]["box"], b)
                if v > best_iou:
                    best, best_iou = i, v
            if best is not None:
                assigned[best] = tid
                used.add(best)
        out = []
        for i, b in enumerate(boxes):
            if i in assigned:
                tid = assigned[i]
                self.tracks[tid] = {"box": b, "miss": 0, "last_send": self.tracks[tid].get("last_send", 0)}
            else:
                tid = self.next_id
                self.next_id += 1
                self.tracks[tid] = {"box": b, "miss": 0, "last_send": 0}
            out.append((tid, b))
        for tid in list(self.tracks):
            if tid not in [t for t, _ in out]:
                self.tracks[tid]["miss"] += 1
                if self.tracks[tid]["miss"] > self.max_miss:
                    del self.tracks[tid]
        return out


def load_yolo():
    try:
        from ultralytics import YOLO
    except ImportError:
        print("[cctv] ultralytics belum install -> mode fallback frame utuh. Install: pip install ultralytics")
        return None
    try:
        m = YOLO(YOLO_MODEL)
        print(f"[cctv] YOLO '{YOLO_MODEL}' siap")
        return m
    except Exception as e:  # noqa: BLE001
        print(f"[cctv] YOLO gagal load ({e}) -> mode fallback frame utuh")
        return None


def detect_persons(model, frame):
    try:
        res = model.predict(frame, classes=[0], conf=PERSON_CONF, verbose=False)[0]
    except Exception as e:  # noqa: BLE001
        print(f"[cctv] deteksi gagal: {e}")
        return []
    h, w = frame.shape[:2]
    boxes = []
    for b in getattr(res, "boxes", []) or []:
        try:
            x1, y1, x2, y2 = [int(v) for v in b.xyxy[0].tolist()]
        except Exception:
            continue
        x1, y1 = max(0, x1), max(0, y1)
        x2, y2 = min(w, x2), min(h, y2)
        if x2 - x1 < 40 or y2 - y1 < 80:
            continue
        boxes.append((x1, y1, x2, y2))
    return boxes


def crop_person(frame, box, pad=0.1):
    h, w = frame.shape[:2]
    x1, y1, x2, y2 = box
    bw, bh = x2 - x1, y2 - y1
    x1 = max(0, int(x1 - bw * pad))
    y1 = max(0, int(y1 - bh * pad))
    x2 = min(w, int(x2 + bw * pad))
    y2 = min(h, int(y2 + bh * pad))
    return frame[y1:y2, x1:x2]


def fallback_loop(cap):
    print(f"[cctv] fallback: frame utuh -> {LARAVEL}/camera/sighting tiap {INTERVAL}dtk")
    while True:
        ok, frame = cap.read()
        if not ok:
            print("Frame gagal, reconnect 3dtk...")
            time.sleep(3)
            cap.open(RTSP)
            continue
        _, buf = cv2.imencode(".jpg", frame, [cv2.IMWRITE_JPEG_QUALITY, 85])
        try:
            send_crop(buf.tobytes(), datetime.now().strftime("%Y-%m-%d %H:%M:%S"))
        except Exception as e:  # noqa: BLE001
            print(f"[cctv] kirim gagal: {e}")
        time.sleep(INTERVAL)


def main():
    if not RTSP:
        print("CCTV_RTSP_URL kosong. Isi RTSP CCTV DS-2CD2063G0-I dulu.")
        return
    cap = cv2.VideoCapture(RTSP)
    if not cap.isOpened():
        print("Gagal buka RTSP. Cek URL/user/pass/jaringan kamera.")
        return
    model = load_yolo()
    if model is None:
        fallback_loop(cap)
        return
    tracker = IoUTracker()
    print(f"[cctv] YOLO+tracker jalan -> {LARAVEL}/camera/sighting (kamera {CAM_ID})")
    last_detect = 0.0
    while True:
        ok, frame = cap.read()
        if not ok:
            print("Frame gagal, reconnect 3dtk...")
            time.sleep(3)
            cap.open(RTSP)
            continue
        now = time.time()
        if now - last_detect < DETECT_SECONDS:
            continue
        last_detect = now
        boxes = detect_persons(model, frame)
        for tid, box in tracker.update(boxes):
            st = tracker.tracks.get(tid, {})
            if now - st.get("last_send", 0) < RESEND_SECONDS:
                continue
            crop = crop_person(frame, box)
            if crop is None or crop.size == 0:
                continue
            _, buf = cv2.imencode(".jpg", crop, [cv2.IMWRITE_JPEG_QUALITY, 85])
            try:
                send_crop(buf.tobytes(), datetime.now().strftime("%Y-%m-%d %H:%M:%S"))
                tracker.tracks[tid]["last_send"] = now
                print(f"[cctv] track-{tid} box={box} terkirim")
            except Exception as e:  # noqa: BLE001
                print(f"[cctv] kirim gagal: {e}")


if __name__ == "__main__":
    main()
