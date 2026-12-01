"""Penjaga absensi terminal — pelengkap jalur push, bukan pengganti.

Kamera DS-K1TA70MI-T kadang berhenti mengirim peristiwa (subscription hidup, tapi perangkat
tidak mengirim apa-apa, termasuk heartbeat). Skrip ini membaca log peristiwa perangkat lewat
ISAPI (read-only), lalu mengirim peristiwa wajah yang BELUM diproses ke jalur produksi yang
sama persis seperti tap langsung: POST /py/camera/hik-event di :8001 -> Laravel.

Tidak mengubah kode mana pun, tidak menulis database langsung. Dedup memakai serial yang sama
dengan push asli (accesscontroller-YYYYMMDDHHMM-EMPLOYEE), jadi kalau push hidup lagi,
peristiwa yang sama tidak akan tercatat dua kali.

Pakai:
    python penjaga-absensi-terminal.py --sekali     # satu kali sapuan, lalu berhenti
    python penjaga-absensi-terminal.py              # berulang tiap 45 detik (Ctrl+C berhenti)
"""
import argparse
import json
import time

import requests
from sqlalchemy import text

from python_api.core.config import settings
from python_api.core.db import SessionLocal
from python_api.services import hik_sync as hs

BATAS_BASIS = int(getattr(settings, "hik_fresh_seconds", 300) or 300)
# Cadangan kelonggaran: peristiwa yang terlalu mepet ke batas kesegaran tidak dikirim supaya
# Laravel tidak sempat mencatatnya sebagai "gagal: event basi" (baris gagal hanya jadi noise).
KELONGGARAN = 45
BATAS_KIRIM = max(30, BATAS_BASIS - KELONGGARAN)
HALAMAN = 50


def parsed_time(waktu):
    return time.strptime(waktu[:19], "%Y-%m-%dT%H:%M:%S")


def serial_dari(waktu, eno):
    """Sama persis dengan serial yang dihitung produksi: dev_norm = 'accesscontroller'."""
    return "accesscontroller-{}{}".format(waktu[5:10].replace("-", "") + waktu[11:16].replace(":", ""), eno)


def peristiwa_wajah():
    """Peristiwa wajah (major=5, minor=75) dari log perangkat, terbaru lebih dulu."""
    body = {"AcsEventCond": {"searchID": f"j{int(time.time()) % 100000}", "startEventTime": time.strftime("%Y-%m-%dT00:00:00"),
            "endEventTime": time.strftime("%Y-%m-%dT23:59:59"), "major": 5, "minor": 0,
            "searchResultPosition": 0, "maxResults": HALAMAN}}
    r = requests.post(hs._base() + "/ISAPI/AccessControl/AcsEvent?format=json",
                      json=body, auth=hs._auth(), timeout=settings.hik_timeout)
    d = (r.json() or {}).get("AcsEvent") or {}
    total = int(d.get("totalMatches") or 0)
    dapat, pos = [], max(0, total - 200)
    while pos < total:
        body["AcsEventCond"]["searchID"] = f"j{int(time.time()) % 100000}{pos}"
        body["AcsEventCond"]["searchResultPosition"] = pos
        rr = requests.post(hs._base() + "/ISAPI/AccessControl/AcsEvent?format=json",
                           json=body, auth=hs._auth(), timeout=settings.hik_timeout)
        info = (rr.json() or {}).get("AcsEvent") or {}
        isi = info.get("InfoList") or []
        if not isi:
            break
        dapat += isi
        pos += len(isi)
    return [x for x in dapat if x.get("minor") == 75 and str(x.get("employeeNoString", "")).startswith("MG")]


def sudah_diproses(serial, waktu, eno):
    """Cek dua bentuk: serial push asli, atau baris employee+menit yang sama.

    Baris hasil impor manual memakai prefix 'hik-', jadi pencocokan hanya lewat serial
    saja tidak cukup; karena itu ikut diperiksa peristiwa pada menit yang sama.
    """
    db = SessionLocal()
    try:
        detik = time.mktime(parsed_time(waktu))
        batas_akhir = time.strftime("%Y-%m-%d %H:%M:%S", time.localtime(detik + 90))
        batas_awal = time.strftime("%Y-%m-%d %H:%M:%S", time.localtime(detik - 90))
        bila = db.execute(
            text("SELECT 1 FROM hikvision_events "
                 "WHERE serial_no = :s OR (employee_no = :e AND occurred_at BETWEEN :a AND :b) LIMIT 1"),
            {"s": serial, "e": eno, "a": batas_awal, "b": batas_akhir},
        ).first()
        return bila is not None
    finally:
        db.close()


def kirim(e):
    """Kirim satu peristiwa wajah ke jalur produksi, meniru bentuk kiriman perangkat."""
    eno = str(e["employeeNoString"])
    waktu = str(e["time"])
    serial = serial_dari(waktu, eno)
    if sudah_diproses(serial, waktu, eno):
        return "sudah"
    if abs(time.time() - time.mktime(parsed_time(waktu))) > BATAS_KIRIM:
        return f"basi (di luar {BATAS_BASIS}dtk, tidak dikirim supaya tidak jadi baris gagal)"
    foto = b""
    if e.get("pictureURL"):
        r = requests.get(e["pictureURL"], auth=hs._auth(), timeout=settings.hik_timeout)
        foto = r.content if r.ok else b""
    if len(foto) < 1000:
        return "tanpa foto"
    muatan = {"ipAddress": (hs._base().split("//")[-1]), "portNo": "8001", "protocol": "HTTP",
              "channelID": 1, "dateTime": waktu, "activePostCount": 1, "eventType": "AccessControllerEvent",
              "eventState": "active", "eventDescription": "Access Controller Event",
              "AccessControllerEvent": {"deviceName": e.get("deviceName") or "Access Controller",
                                        "majorEventType": 5, "subEventType": 75,
                                        "employeeNoString": eno, "name": e.get("name") or "",
                                        "cardReaderKind": 1, "doorNo": 1, "serialNo": serial}}
    try:
        r = requests.post("http://127.0.0.1:8001/py/camera/hik-event",
                          headers={"X-Hik-Secret": settings.hik_event_secret or ""},
                          data={"event_log": json.dumps(muatan, ensure_ascii=False)},
                          files={"picture": ("picture.jpg", foto, "image/jpeg")}, timeout=30)
        return f"HTTP {r.status_code} {r.text[:120]}"
    except requests.RequestException as ex:
        return f"GAGAL {ex}"


def sapu():
    try:
        daftar = peristiwa_wajah()
    except (requests.RequestException, ValueError) as e:
        print(f"[{time.strftime('%H:%M:%S')}] terminal tidak terbaca: {e}", flush=True)
        return 0
    sudah = 0
    baru = 0
    for e in daftar:
        hasil = kirim(e)
        if hasil.startswith("sudah"):
            sudah += 1
            continue
        print(f"[{time.strftime('%H:%M:%S')}] {e['time'][11:19]} {e['employeeNoString']} -> {hasil}", flush=True)
        if hasil.startswith("HTTP"):
            baru += 1
    print(f"[{time.strftime('%H:%M:%S')}] sapuan selesai: {len(daftar)} kejadian wajah ({sudah} sudah tercatat)", flush=True)
    return baru


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--sekali", action="store_true", help="satu sapuan lalu keluar")
    ap.add_argument("--jeda", type=int, default=45, help="detik antar sapuan")
    a = ap.parse_args()
    print(f"penjaga absensi: terminal={hs._base()} pendengar=:8001 batas segar={BATAS_BASIS}dtk jeda={a.jeda}dtk", flush=True)
    while True:
        try:
            n = sapu()
            if n:
                print(f"  {n} peristiwa diteruskan", flush=True)
        except Exception as ex:  # noqa: BLE001 - penjaga tidak boleh mati karena satu kesalahan
            print(f"  sapuan gagal: {type(ex).__name__} {ex}", flush=True)
        if a.sekali:
            break
        time.sleep(a.jeda)


if __name__ == "__main__":
    main()
