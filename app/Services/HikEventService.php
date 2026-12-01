<?php

namespace App\Services;

use App\Models\CameraAbsensi;
use App\Models\HikvisionEvent;
use App\Models\Presensi;
use App\Repositories\KunjunganRepository;
use App\Repositories\PesertaRepository;
use App\Repositories\PresensiRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class HikEventService
{
    protected $identity;

    protected $pesertaRepo;

    protected $presensiRepo;

    protected $kunjunganRepo;

    protected $settings;

    protected $hariKerja;

    public function __construct(
        IdentityService $identity,
        PesertaRepository $pesertaRepo,
        PresensiRepository $presensiRepo,
        KunjunganRepository $kunjunganRepo,
        ?SettingService $settings = null,
        HariKerjaService $hariKerja
    ) {
        $this->identity = $identity;
        $this->pesertaRepo = $pesertaRepo;
        $this->presensiRepo = $presensiRepo;
        $this->kunjunganRepo = $kunjunganRepo;
        $this->settings = $settings;
        $this->hariKerja = $hariKerja;
    }

    protected function cameraId($deviceId): int
    {
        $cam = CameraAbsensi::where('device_identifier', $deviceId)->first()
            ?? CameraAbsensi::where('jenis_camera', 'hikvision')->orderBy('camera_id')->first()
            ?? CameraAbsensi::orderBy('camera_id')->first();
        if (! $cam) {
            throw new \Exception('Kamera tidak terdaftar: '.($deviceId ?: 'hik-terminal-01'), 500);
        }

        return (int) $cam->camera_id;
    }

    protected function fmtDurasi(int $menit): string
    {
        $menit = max(0, $menit);
        if ($menit <= 0) {
            return '0 menit';
        }
        $j = intdiv($menit, 60);
        $s = $menit % 60;
        if ($j && $s) {
            return "{$j} jam {$s} menit";
        }
        if ($j) {
            return "{$j} jam";
        }

        return "{$s} menit";
    }

    protected function catatanCepat(Carbon $at, Carbon $jamPulang): ?string
    {
        $early = $at->diffInMinutes($jamPulang, false);
        if ($early <= 0) {
            return null;
        }

        return 'Pulang cepat ('.$this->fmtDurasi((int) $early).')';
    }

    protected function absenTimes(Carbon $at): array
    {
        $d = $at->format('Y-m-d');
        if ($this->settings) {
            try {
                $j = $this->settings->jamKerja();

                return [
                    Carbon::parse("{$d} {$j['masuk_awal']}"),
                    Carbon::parse("{$d} {$j['masuk_akhir']}"),
                    Carbon::parse("{$d} {$j['terlambat_akhir']}"),
                    Carbon::parse("{$d} {$j['checkout_awal']}"),
                    Carbon::parse("{$d} {$j['checkout_akhir']}"),
                    Carbon::parse("{$d} {$j['jam_pulang']}"),
                ];
            } catch (\Throwable $e) {
            }
        }
        $p = fn (string $v, string $def) => Carbon::parse("{$d} ".(trim($v) !== '' ? $v : $def));
        $masukAwal = $p((string) env('ABSEN_MASUK_AWAL', '08:00'), '08:00');
        $masukAkhir = $p((string) env('ABSEN_MASUK_AKHIR', '08:15'), '08:15');
        $terlambatAkhir = $p((string) env('ABSEN_TERLAMBAT_AKHIR', '12:30'), '12:30');
        $checkoutAwal = $p((string) env('ABSEN_CHECKOUT_AWAL', '12:31'), '12:31');
        $checkoutAkhir = $p((string) env('ABSEN_CHECKOUT_AKHIR', '17:00'), '17:00');
        $jamPulang = $p((string) env('ABSEN_JAM_PULANG', '16:30'), '16:30');

        return [$masukAwal, $masukAkhir, $terlambatAkhir, $checkoutAwal, $checkoutAkhir, $jamPulang];
    }

    protected function logEvent(int $cameraId, string $serial, ?string $employeeNo, Carbon $at, string $result, ?string $error = null, array $refs = []): HikvisionEvent
    {
        return HikvisionEvent::updateOrCreate(
            ['camera_id' => $cameraId, 'serial_no' => $serial],
            [
                'employee_no' => $employeeNo,
                'wajah_id' => $refs['wajah_id'] ?? null,
                'peserta_id' => $refs['peserta_id'] ?? null,
                'tamu_id' => $refs['tamu_id'] ?? null,
                'pegawai_id' => $refs['pegawai_id'] ?? null,
                'occurred_at' => $at,
                'processed_at' => Carbon::now(),
                'result' => $result,
                'error_message' => $error,
            ]
        );
    }

    public function handleTap(array $data, $snapshotFile = null): array
    {
        $employeeNo = strtoupper(trim((string) ($data['employee_no'] ?? '')));
        $occurredAt = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : Carbon::now();
        $occurredAt = $occurredAt->setTimezone('Asia/Jakarta');
        if ($this->hariKerja?->isLibur($occurredAt)) {
            $this->logEvent($this->cameraId($data['device_id'] ?? 'hik-terminal-01'), 'holiday-'.$occurredAt->format('YmdHis'), $employeeNo ?: null, $occurredAt, 'gagal', 'rejected: '.$this->hariKerja->alasan($occurredAt));
            return ['type' => 'unknown', 'action' => 'rejected'];
        }
        $cmp = $occurredAt->copy()->second(0)->microsecond(0);
        $deviceId = $data['device_id'] ?? 'hik-terminal-01';
        $cameraId = $this->cameraId($deviceId);
        $devNorm = strtolower(trim(preg_replace('/\s+/', '', (string) $deviceId)));
        if ($devNorm === '' || in_array($devNorm, ['null', 'none', 'unknown', '-'], true)) {
            $devNorm = 'hik';
        }
        $serial = trim((string) ($data['serial'] ?? ''));
        if ($serial === '') {
            $serial = $devNorm.'-'.$occurredAt->format('YmdHi').'-'.$employeeNo;
        }

        if (! $snapshotFile) {
            $this->logEvent($cameraId, $serial, $employeeNo ?: null, $occurredAt, 'gagal', 'rejected: tanpa foto snapshot');

            return ['type' => 'unknown', 'action' => 'rejected'];
        }
        if (abs(Carbon::now('Asia/Jakarta')->diffInSeconds($occurredAt)) > (int) env('HIK_FRESH_SECONDS', 300)) {
            $this->logEvent($cameraId, $serial, $employeeNo ?: null, $occurredAt, 'gagal', 'rejected: event basi, wajah wajib fresh');

            return ['type' => 'unknown', 'action' => 'rejected'];
        }
        $dup = HikvisionEvent::where('camera_id', $cameraId)->where('serial_no', $serial)->first();
        if ($dup && $dup->result !== 'gagal') {
            return ['type' => 'unknown', 'action' => 'duplicate'];
        }

        $ext = $snapshotFile->getClientOriginalExtension() ?: 'jpg';
        $snapshotPath = Storage::disk('public')->putFileAs('', $snapshotFile, 'hik/'.$occurredAt->format('Ymd_His').'_'.uniqid().'.'.$ext);

        $preDecided = ($data['pre_decided'] ?? '') === '1';
        $keputusanAksi = $data['keputusan_aksi'] ?? null;
        $keputusanStatus = $data['keputusan_status'] ?? null;
        $keputusanAlasan = $data['keputusan_alasan'] ?? null;

        $resolved = $this->identity->resolveByEmployeeNo($employeeNo);

        if ($preDecided && $keputusanAksi === 'tolak') {
            $this->logEvent($cameraId, $serial, $employeeNo ?: null, $occurredAt, 'gagal', 'rejected: '.($keputusanAlasan ? substr((string) $keputusanAlasan, 0, 240) : 'ditolak aturan absensi'));

            return ['type' => $resolved['type'] ?? 'unknown', 'action' => 'rejected'];
        }

        if ($resolved['type'] === 'unknown') {
            $this->logEvent($cameraId, $serial, $employeeNo ?: null, $occurredAt, 'tidak_dikenal', 'unknown: employee_no tidak dikenal');

            return ['type' => 'unknown', 'action' => 'unknown'];
        }

        if ($resolved['type'] === 'pegawai') {
            $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'pegawai', 'rekap: pegawai', [
                'pegawai_id' => $resolved['id'],
            ]);

            return ['type' => 'pegawai', 'action' => 'rekap'];
        }

        if ($resolved['type'] === 'tamu') {
            $tamu = $resolved['data'];
            $open = $this->kunjunganRepo->findOpenByTamuId($tamu->id);

            if ($open && ($open->kamera_asal === 'cctv') && $occurredAt->gte(Carbon::parse($open->waktu_in))) {
                $this->kunjunganRepo->update($open->id, ['waktu_out' => $occurredAt, 'kamera_asal' => 'cctv', 'camera_id' => $cameraId]);
                $action = 'check-out';
            } elseif ($open && $open->kamera_asal !== 'cctv') {
                $this->kunjunganRepo->update($open->id, [
                    'waktu_in' => $occurredAt,
                    'camera_id' => $cameraId,
                    'face_data_id' => $data['face_data_id'] ?? $open->face_data_id,
                    'tujuan' => $data['tujuan'] ?? $open->tujuan,
                    'bertemu' => $data['bertemu'] ?? $open->bertemu,
                    'kamera_asal' => 'cctv',
                ]);
                $open = $this->kunjunganRepo->findById($open->id);
                $action = 'check-in';
            } else {
                $form = $this->kunjunganRepo->findLastFormByTamuId($tamu->id);
                $open = $this->kunjunganRepo->create([
                    'tamu_id' => $tamu->id,
                    'camera_id' => $cameraId,
                    'face_data_id' => $data['face_data_id'] ?? null,
                    'tujuan' => $data['tujuan'] ?? $form?->tujuan ?? 'Kunjungan via terminal Hikvision',
                    'bertemu' => $data['bertemu'] ?? $form?->bertemu ?? null,
                    'waktu_in' => $occurredAt,
                    'kamera_asal' => 'cctv',
                ]);
                $action = 'check-in';
            }

            $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'tamu', $action.': kunjungan', ['tamu_id' => $tamu->id]);

            return ['type' => 'tamu', 'action' => $action, 'kunjungan' => $open];
        }

        $peserta = $resolved['data'];
        if (! $peserta->isActive()) {
            $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'gagal', 'rejected: peserta tidak aktif');
            throw new \Exception('Peserta tidak aktif atau belum diverifikasi', 403);
        }

        $open = $this->presensiRepo->findOpenByPeserta($peserta->peserta_id, $occurredAt);
        [$masukAwal, $masukAkhir, $terlambatAkhir, $checkoutAwal, $checkoutAkhir, $jamPulang] = $this->absenTimes($occurredAt);
        $inCheckinWindow = $cmp->lte($terlambatAkhir);
        $inCheckoutWindow = $cmp->gte($checkoutAwal) && $cmp->lte($checkoutAkhir);
        $afterAll = $cmp->gt($checkoutAkhir);

        if ($open && Carbon::parse($open->waktu_in)->isSameDay($occurredAt) && $occurredAt->gte(Carbon::parse($open->waktu_in))) {
            if ($inCheckinWindow) {
                $event = $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'presensi', 'already-checked-in: pakai waktu paling awal', ['peserta_id' => $peserta->peserta_id, 'wajah_id' => $open->wajah_id]);

                return ['type' => 'peserta', 'action' => 'already-checked-in', 'presensi' => $open, 'peserta' => $peserta];
            }
            if ($inCheckoutWindow || $afterAll) {
                $catatan = $inCheckoutWindow ? $this->catatanCepat($occurredAt, $jamPulang) : null;
                $update = ['waktu_out' => $occurredAt, 'status' => Presensi::STATUS_KELUAR];
                if ($snapshotPath) {
                    $update['foto_out'] = $snapshotPath;
                }
                $update['catatan_keluar'] = $catatan;
                $masuk = $open->catatan_masuk;
                if ($masuk === null && $open->catatan && ! str_starts_with($open->catatan, 'Pulang cepat')) {
                    $masuk = $open->catatan;
                }
                $update['catatan_masuk'] = $masuk;
                $update['catatan'] = $masuk
                    ? ($catatan ? $masuk.'; '.$catatan : $masuk)
                    : $catatan;
                $this->presensiRepo->update($open->id, $update);
                $action = 'check-out';
                $presensi = $this->presensiRepo->findById($open->id);
            } else {
                $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'gagal', 'rejected: Checkout mulai '.$checkoutAwal->format('H:i'));

                return ['type' => 'peserta', 'action' => 'rejected'];
            }
        } else {
            $closed = $this->presensiRepo->findClosedToday($peserta->peserta_id, $occurredAt);
            if ($closed) {
                if ($inCheckoutWindow && $occurredAt->gt(Carbon::parse($closed->waktu_out))) {
                    $catatan = $this->catatanCepat($occurredAt, $jamPulang);
                    $update = ['waktu_out' => $occurredAt];
                    if ($snapshotPath) {
                        $update['foto_out'] = $snapshotPath;
                    }
                    if ($catatan) {
                        $update['catatan_keluar'] = $catatan;
                        if (str_starts_with($catatan, 'Pulang cepat')) {
                            $update['is_pulang_cepat'] = true;
                            if (preg_match('/Pulang cepat \((\d+)\s*jam\s*(\d+)\s*menit\)/i', $catatan, $m)) {
                                $update['pulang_cepat_menit'] = ($m[1] * 60) + $m[2];
                            } elseif (preg_match('/Pulang cepat \((\d+)\s*menit\)/i', $catatan, $m)) {
                                $update['pulang_cepat_menit'] = (int) $m[1];
                            }
                        }
                    } else {
                        $update['catatan_keluar'] = null;
                    }
                    $masuk = $closed->catatan_masuk;
                    if ($masuk === null && $closed->catatan && ! str_starts_with($closed->catatan, 'Pulang cepat')) {
                        $masuk = $closed->catatan;
                    }
                    $update['catatan_masuk'] = $masuk;
                    $update['catatan'] = $masuk
                        ? ($update['catatan_keluar'] ? $masuk.'; '.$update['catatan_keluar'] : $masuk)
                        : ($update['catatan_keluar'] ?? null);
                    $this->presensiRepo->update($closed->id, $update);
                    $presensi = $this->presensiRepo->findById($closed->id);
                    $action = 'update-out';
                } else {
                    $event = $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'presensi', 'already-checked-in: pakai waktu paling lama', ['peserta_id' => $peserta->peserta_id, 'wajah_id' => $closed->wajah_id]);

                    return ['type' => 'peserta', 'action' => 'already-checked-in', 'presensi' => $closed, 'peserta' => $peserta];
                }
            } elseif ($inCheckinWindow) {
                $late = 0;
                if ($preDecided && in_array($keputusanStatus, Presensi::STATUSES, true)) {
                    $status = $keputusanStatus;
                    if ($status === Presensi::STATUS_MASUK) {
                        $catatan = $keputusanAlasan ?: 'Tepat waktu';
                    } elseif ($status === Presensi::STATUS_TERLAMBAT) {
                        $catatan = $keputusanAlasan ?: ('Terlambat '.$this->fmtDurasi(max(0, (int) $masukAwal->diffInMinutes($occurredAt, false))));
                        $late = max(0, (int) $masukAwal->diffInMinutes($occurredAt, false));
                    } else {
                        $catatan = $keputusanAlasan ?: null;
                    }
                } else {
                    if ($occurredAt->lt($masukAwal)) {
                        $status = Presensi::STATUS_MASUK;
                        $catatan = 'Check-in awal';
                    } elseif ($occurredAt->lte($masukAkhir)) {
                        $status = Presensi::STATUS_MASUK;
                        $catatan = 'Tepat waktu';
                    } elseif ($occurredAt->lte($terlambatAkhir)) {
                        $status = Presensi::STATUS_TERLAMBAT;
                        $late = max(0, (int) $masukAwal->diffInMinutes($occurredAt, false));
                        $catatan = 'Terlambat '.$this->fmtDurasi($late);
                    } else {
                        $status = Presensi::STATUS_MASUK;
                        $catatan = null;
                    }
                }
                $presensi = $this->presensiRepo->create([
                    'peserta_id' => $peserta->peserta_id,
                    'camera_id' => $cameraId,
                    'wajah_id' => $peserta->wajah->wajah_id ?? $data['wajah_id'] ?? null,
                    'waktu_in' => $occurredAt,
                    'foto_in' => $snapshotPath,
                    'status' => $status,
                    'catatan' => $catatan,
                    'catatan_masuk' => $catatan,
                    'catatan_keluar' => null,
                    'is_terlambat' => $late > 0,
                    'terlambat_menit' => $late > 0 ? $late : null,
                ]);
                $action = 'check-in';
            } elseif ($inCheckoutWindow) {
                // Tap sore tanpa check-in pagi: auto-open 12:31, tap berikutnya baru checkout.
                $soreIn = Carbon::parse($occurredAt->format('Y-m-d').' '.$checkoutAwal->format('H:i'));
                $presensi = $this->presensiRepo->create([
                    'peserta_id' => $peserta->peserta_id,
                    'camera_id' => $cameraId,
                    'wajah_id' => $peserta->wajah->wajah_id ?? $data['wajah_id'] ?? null,
                    'waktu_in' => $soreIn,
                    'foto_in' => $snapshotPath,
                    'status' => Presensi::STATUS_MASUK,
                    'catatan' => 'Check-in sore '.$checkoutAwal->format('H:i'),
                    'catatan_masuk' => 'Check-in sore '.$checkoutAwal->format('H:i'),
                    'catatan_keluar' => null,
                ]);
                $action = 'check-in-sore';
            } else {
                $msg = $afterAll || $inCheckoutWindow ? 'Belum check-in hari ini' : 'Di luar jam absen 08:00-17:00';
                $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'gagal', 'rejected: '.$msg);

                return ['type' => 'peserta', 'action' => 'rejected'];
            }
        }

        $event = $this->logEvent($cameraId, $serial, $employeeNo, $occurredAt, 'presensi', $action.': presensi tersimpan', ['peserta_id' => $peserta->peserta_id, 'wajah_id' => $presensi->wajah_id]);
        if (! $presensi->hik_event_id) {
            $this->presensiRepo->update($presensi->id, ['hik_event_id' => $event->event_id]);
            $presensi->hik_event_id = $event->event_id;
        }

        return ['type' => 'peserta', 'action' => $action, 'presensi' => $presensi, 'peserta' => $peserta];
    }
}
