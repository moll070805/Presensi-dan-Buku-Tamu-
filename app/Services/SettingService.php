<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    public function defaults(): array
    {
        return [
            'app.name' => 'Absensi Peserta Magang',
            'app.instansi' => '',
            'app.alamat' => '',
            'app.timezone' => config('app.timezone', 'Asia/Jakarta'),
            'app.date_format' => 'd M Y',
            'app.log_retention_days' => '90',
            'app.logo' => '',
            'kerja.jam_masuk' => config('absensi.jam_masuk', '08:00'),
            'kerja.jam_pulang' => config('absensi.jam_pulang', '16:00'),
            'kerja.toleransi_menit' => (string) config('absensi.toleransi_menit', 15),
            'hik.ip' => (string) env('HIK_HOST', ''),
            'hik.port' => '80',
            'hik.model' => 'Hikvision DS-K1TA70MI-T',
            'hik.username' => env('HIK_USER', 'admin'),
            'hik.sync_interval' => '5',
            'hik.auto_sync' => '1',
            'hik.last_ok_at' => '',
            'absen.masuk_awal' => (string) env('ABSEN_MASUK_AWAL', '08:00'),
            'absen.masuk_akhir' => (string) env('ABSEN_MASUK_AKHIR', '08:15'),
            'absen.terlambat_akhir' => (string) env('ABSEN_TERLAMBAT_AKHIR', '12:30'),
            'absen.checkout_awal' => (string) env('ABSEN_CHECKOUT_AWAL', '12:31'),
            'absen.checkout_akhir' => (string) env('ABSEN_CHECKOUT_AKHIR', '17:00'),
            'notif.email_harian' => '0',
            'notif.push_terlambat' => '0',
            'notif.pengingat_otomatis' => '0',
            'backup.auto' => '0',
            'backup.last_at' => '',
            'security.require_face' => '1',
        ];
    }

    public function all(): array
    {
        $merged = $this->defaults();
        try {
            $rows = Setting::all();
            foreach ($rows as $row) {
                $merged[$row->key] = $row->value ?? '';
            }
        } catch (\Throwable $e) {
        }

        return $merged;
    }

    public function update(array $data): array
    {
        $allowed = array_keys($this->defaults());
        $saved = [];
        foreach ($data as $key => $value) {
            if (! in_array($key, $allowed, true)) {
                continue;
            }
            try {
                $normalized = $value === null ? '' : (string) $value;
                Setting::updateOrCreate(['key' => $key], ['value' => $normalized]);
                $saved[$key] = $normalized;
            } catch (\Throwable $e) {
            }
        }

        return $saved;
    }

    public function get(string $key, string $default = ''): string
    {
        try {
            $row = Setting::where('key', $key)->first();
            if ($row && trim((string) $row->value) !== '') {
                return (string) $row->value;
            }
        } catch (\Throwable $e) {
        }

        return $this->defaults()[$key] ?? $default;
    }

    public function jamKerja(): array
    {
        $tol = (int) $this->get('kerja.toleransi_menit', (string) config('absensi.toleransi_menit', 15));

        return [
            'jam_masuk' => $this->get('kerja.jam_masuk', (string) config('absensi.jam_masuk', '08:00')),
            'jam_pulang' => $this->get('kerja.jam_pulang', (string) config('absensi.jam_pulang', '16:00')),
            'toleransi_menit' => max(0, $tol),
            'masuk_awal' => $this->get('absen.masuk_awal', (string) env('ABSEN_MASUK_AWAL', '08:00')),
            'masuk_akhir' => $this->get('absen.masuk_akhir', (string) env('ABSEN_MASUK_AKHIR', '08:15')),
            'terlambat_akhir' => $this->get('absen.terlambat_akhir', (string) env('ABSEN_TERLAMBAT_AKHIR', '12:30')),
            'checkout_awal' => $this->get('absen.checkout_awal', (string) env('ABSEN_CHECKOUT_AWAL', '12:31')),
            'checkout_akhir' => $this->get('absen.checkout_akhir', (string) env('ABSEN_CHECKOUT_AKHIR', '17:00')),
        ];
    }

    public function requireFace(): bool
    {
        return $this->get('security.require_face', '1') === '1';
    }

    public function markHikOk(): void
    {
        try {
            Setting::updateOrCreate(['key' => 'hik.last_ok_at'], ['value' => now()->toDateTimeString()]);
        } catch (\Throwable $e) {
        }
        Cache::forget('hik_status_probe');
    }
}
