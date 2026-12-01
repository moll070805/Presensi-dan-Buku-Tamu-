<?php

namespace App\Console\Commands;

use App\Models\PesertaMagang;
use App\Models\Presensi;
use App\Services\HariKerjaService;
use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AlpaOtomatisCommand extends Command
{
    protected $signature = 'alpa:otomatis';

    protected $description = 'Set alpa or auto checkout for participants at the end of the day';

    public function handle(SettingService $settings, HariKerjaService $hariKerja)
    {
        $today = Carbon::now('Asia/Jakarta');
        if ($today->lt(Carbon::parse($today->format('Y-m-d').' 18:00', 'Asia/Jakarta'))) {
            $this->info('Belum waktunya menjalankan ALPA otomatis. Proses dimulai pukul 18:00.');

            return self::SUCCESS;
        }
        if ($hariKerja->isLibur($today)) {
            $this->info('Hari libur, alpa dan auto-checkout dilewati.');

            return self::SUCCESS;
        }
        $jamKerja = $settings->jamKerja();
        $defaultJamPulang = $jamKerja['jam_pulang'] ?? '16:00';
        $waktuOutDefault = Carbon::parse($today->format('Y-m-d').' '.$defaultJamPulang);

        $peserta = PesertaMagang::where('status', 'aktif')
            ->where(fn ($q) => $q->whereNull('periode_mulai')->orWhereDate('periode_mulai', '<=', $today))
            ->where(fn ($q) => $q->whereNull('periode_selesai')->orWhereDate('periode_selesai', '>=', $today))
            ->get();

        $alpaCount = 0;
        $autoCheckoutCount = 0;

        foreach ($peserta as $p) {
            $presensi = Presensi::where('peserta_id', $p->peserta_id)
                ->whereDate('waktu_in', $today)
                ->first();

            if (! $presensi) {
                Presensi::create([
                    'peserta_id' => $p->peserta_id,
                    'waktu_in' => $today->copy()->startOfDay(),
                    'status' => Presensi::STATUS_MASUK,
                    'catatan' => 'ALPA|Otomatis|Tidak ada aktivitas',
                    'catatan_masuk' => 'ALPA|Otomatis|Tidak ada aktivitas',
                    'catatan_keluar' => null,
                ]);
                $alpaCount++;
            } elseif (! $presensi->waktu_out) {
                $catatanMasuk = (string) ($presensi->catatan_masuk ?? '');
                $isPengajuan = str_starts_with(strtoupper($catatanMasuk), 'IZIN|') || str_starts_with(strtoupper($catatanMasuk), 'SAKIT|');

                if ($isPengajuan || str_starts_with(strtoupper($catatanMasuk), 'ALPA|')) {
                    continue;
                }

                $catatanKeluar = 'Check-out otomatis (sistem)';
                $catatanMasukVal = $presensi->catatan_masuk;
                $catatanGabungan = $catatanMasukVal ? $catatanMasukVal.', '.$catatanKeluar : $catatanKeluar;

                $presensi->update([
                    'waktu_out' => $waktuOutDefault,
                    'status' => Presensi::STATUS_KELUAR,
                    'catatan_keluar' => $catatanKeluar,
                    'catatan' => $catatanGabungan,
                ]);
                $autoCheckoutCount++;
            }
        }

        $this->info("Berhasil menambahkan {$alpaCount} data alpa dan {$autoCheckoutCount} auto-checkout otomatis.");
    }
}
