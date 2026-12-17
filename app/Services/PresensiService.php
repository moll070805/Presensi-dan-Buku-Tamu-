<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\PesertaMagang;
use App\Models\Presensi;
use App\Models\User;
use App\Repositories\PesertaRepository;
use App\Repositories\PresensiRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class PresensiService
{
    protected $presensiRepo;

    protected $pesertaRepo;

    protected $faceService;

    protected $settings;

    protected $hariKerja;

    public function __construct(
        PresensiRepository $presensiRepo,
        PesertaRepository $pesertaRepo,
        FaceService $faceService,
        ?SettingService $settings,
        HariKerjaService $hariKerja
    ) {
        $this->presensiRepo = $presensiRepo;
        $this->pesertaRepo = $pesertaRepo;
        $this->faceService = $faceService;
        $this->settings = $settings;
        $this->hariKerja = $hariKerja;
    }

    protected function jam(): array
    {
        if ($this->settings) {
            try {
                return $this->settings->jamKerja();
            } catch (\Throwable $e) {
            }
        }

        return [
            'masuk_awal' => (string) env('ABSEN_MASUK_AWAL', '08:00'),
            'masuk_akhir' => (string) env('ABSEN_MASUK_AKHIR', '08:15'),
            'terlambat_akhir' => (string) env('ABSEN_TERLAMBAT_AKHIR', '12:30'),
            'checkout_awal' => (string) env('ABSEN_CHECKOUT_AWAL', '12:31'),
            'checkout_akhir' => (string) env('ABSEN_CHECKOUT_AKHIR', '17:00'),
        ];
    }

    protected function needFace(): bool
    {
        if ($this->settings) {
            try {
                return $this->settings->requireFace();
            } catch (\Throwable $e) {
            }
        }

        return true;
    }

    protected function recognize($file): ?array
    {
        if (! $this->needFace()) {
            return null;
        }

        return $this->faceService->recognizeFace($file);
    }

    public function presensiMasuk($file, $pesertaId = null): ?array
    {
        if ($this->hariKerja->isLibur()) {
            throw new \Exception($this->hariKerja->alasan() ?: 'Hari libur', 422);
        }
        $faceRequired = $this->needFace();
        $recognitionResult = $faceRequired ? $this->faceService->recognizeFace($file) : null;

        if (! $recognitionResult && $faceRequired) {
            throw new \Exception('Wajah tidak dikenali', 404);
        }

        $pesertaId = $faceRequired ? $recognitionResult['peserta_id'] : $pesertaId;
        if (! $pesertaId) {
            throw new \Exception('peserta_id wajib saat verifikasi wajah dimatikan', 422);
        }
        $peserta = $this->pesertaRepo->findById($pesertaId);

        if (! $peserta) {
            throw new \Exception('Peserta tidak ditemukan', 404);
        }

        // 2. Cek status peserta
        if (! $peserta->isActive()) {
            throw new \Exception('Peserta tidak aktif atau belum diverifikasi', 403);
        }

        // 3. Cek apakah sudah presensi masuk hari ini
        $todayPresensi = $this->presensiRepo->findTodayByPeserta($pesertaId);
        $hasCheckin = $todayPresensi->filter(function ($item) {
            return is_null($item->waktu_out);
        })->first();

        if ($hasCheckin) {
            throw new \Exception('Anda sudah melakukan presensi masuk hari ini', 409);
        }

        $closedToday = $this->presensiRepo->findClosedToday($pesertaId, Carbon::now());
        if ($closedToday) {
            throw new \Exception('Anda sudah absen hari ini', 409);
        }

        // 4. Simpan foto
        $filename = 'presensi/in/'.$pesertaId.'_'.Carbon::now()->format('Ymd_His').'.jpg';
        $path = $faceRequired || $file ? Storage::disk('public')->putFileAs('', $file, $filename) : null;

        // 5. Status ikut jam di Pengaturan (DB) — masuk s/d masuk_akhir, lalu terlambat s/d terlambat_akhir
        $j = $this->jam();
        $now = Carbon::now();
        $d = $now->format('Y-m-d');
        $masukAwal = Carbon::parse($d.' '.$j['masuk_awal']);
        $masukAkhir = Carbon::parse($d.' '.$j['masuk_akhir']);
        $terlambatAkhir = Carbon::parse($d.' '.$j['terlambat_akhir']);
        if ($now->lt($masukAwal)) {
            $status = Presensi::STATUS_MASUK;
            $catatan = 'Check-in awal';
        } elseif ($now->lte($masukAkhir)) {
            $status = Presensi::STATUS_MASUK;
            $catatan = 'Tepat waktu';
        } elseif ($now->lte($terlambatAkhir)) {
            $status = Presensi::STATUS_TERLAMBAT;
            $late = max(0, (int) $masukAwal->diffInMinutes($now, false));
            $catatan = 'Terlambat '.$this->fmtDurasi($late);
            $lateFlag = true;
            $lateMinutes = $late;
        } else {
            throw new \Exception('Di luar rentang check-in '.$j['masuk_awal'].'-'.$j['terlambat_akhir'], 422);
        }

        // 6. Simpan presensi
        $presensiData = [
            'peserta_id' => $pesertaId,
            'waktu_in' => $now,
            'foto_in' => $path,
            'status' => $status,
            'catatan' => $catatan,
            'catatan_masuk' => $catatan,
            'catatan_keluar' => null,
            'is_terlambat' => $lateFlag ?? false,
            'terlambat_menit' => $lateMinutes ?? null,
        ];

        $presensi = $this->presensiRepo->create($presensiData);

        return [
            'presensi' => $presensi,
            'peserta' => $peserta,
            'face_match' => $recognitionResult,
        ];
    }

    public function presensiKeluar(string $presensiId, $file): ?array
    {
        if ($this->hariKerja->isLibur()) {
            throw new \Exception($this->hariKerja->alasan() ?: 'Hari libur', 422);
        }
        // 1. Cek presensi
        $presensi = $this->presensiRepo->findById($presensiId);

        if (! $presensi) {
            throw new \Exception('Presensi tidak ditemukan', 404);
        }

        // 2. Cek apakah sudah keluar
        if ($presensi->waktu_out) {
            throw new \Exception('Anda sudah melakukan presensi keluar', 409);
        }

        // 2b. Kunci jendela checkout ikut Pengaturan
        $j = $this->jam();
        $nowGate = Carbon::now();
        $checkoutAwalGate = Carbon::parse($nowGate->format('Y-m-d').' '.$j['checkout_awal']);
        if ($nowGate->lt($checkoutAwalGate)) {
            throw new \Exception('Checkout mulai '.$checkoutAwalGate->format('H:i'), 422);
        }

        // 3. Verifikasi wajah sesuai toggle Pengaturan
        $recognitionResult = $this->recognize($file);

        if ($this->needFace() && ! $recognitionResult) {
            throw new \Exception('Wajah tidak dikenali', 404);
        }

        // 4. Verifikasi bahwa wajah cocok dengan peserta
        if ($this->needFace() && $recognitionResult['peserta_id'] !== $presensi->peserta_id) {
            throw new \Exception('Wajah tidak cocok dengan presensi', 403);
        }

        // 5. Simpan foto
        $filename = 'presensi/out/'.$presensi->peserta_id.'_'.Carbon::now()->format('Ymd_His').'.jpg';
        $path = $this->needFace() || $file ? Storage::disk('public')->putFileAs('', $file, $filename) : null;

        // 6. Update presensi
        $now = Carbon::now();
        $updateData = [
            'waktu_out' => $now,
            'foto_out' => $path,
            'status' => $presensi->status === Presensi::STATUS_TERLAMBAT
                ? Presensi::STATUS_TERLAMBAT
                : Presensi::STATUS_KELUAR,
        ];

        // Cek pulang cepat dari checkout_akhir Pengaturan
        $checkoutAkhir = Carbon::parse($now->format('Y-m-d').' '.$this->jam()['checkout_akhir']);
        $early = $now->diffInMinutes($checkoutAkhir, false);

        if ($early > 0) {
            $note = 'Pulang cepat ('.$this->fmtDurasi((int) $early).')';
            $updateData['catatan_keluar'] = $note;
            $updateData['is_pulang_cepat'] = true;
            $updateData['pulang_cepat_menit'] = (int) $early;
        } else {
            $updateData['catatan_keluar'] = null;
        }

        $catatanMasuk = $presensi->catatan_masuk;
        if ($catatanMasuk === null && $presensi->catatan && ! str_starts_with($presensi->catatan, 'Pulang cepat')) {
            $catatanMasuk = $presensi->catatan;
        }
        $catatanKeluar = $updateData['catatan_keluar'] ?? null;
        $updateData['catatan_masuk'] = $catatanMasuk;
        $updateData['catatan'] = $catatanMasuk
            ? ($catatanKeluar ? $catatanMasuk.'; '.$catatanKeluar : $catatanMasuk)
            : $catatanKeluar;

        $this->presensiRepo->update($presensiId, $updateData);

        $waktuIn = Carbon::parse($presensi->waktu_in);
        $durasiMenit = $waktuIn->diffInMinutes($now);

        return [
            'presensi' => $this->presensiRepo->findById($presensiId),
            'durasi' => [
                'menit' => $durasiMenit,
                'jam' => floor($durasiMenit / 60),
                'format' => floor($durasiMenit / 60).' jam '.($durasiMenit % 60).' menit',
            ],
        ];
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

    public function getRiwayatPeserta(string $pesertaId, int $limit = 10, int $page = 1)
    {
        return $this->presensiRepo->findByPesertaId($pesertaId, $limit, $page);
    }

    public function getTodayPresensi(string $pesertaId)
    {
        return $this->presensiRepo->findTodayByPeserta($pesertaId);
    }

    public function getTodayCheckin(string $pesertaId): ?Presensi
    {
        return $this->presensiRepo->findTodayCheckin($pesertaId);
    }

    public function getLaporanPresensi(string $startDate, string $endDate, int $limit = 10, int $page = 1, array $extra = [], string $order = 'asc', ?User $user = null)
    {
        return $this->presensiRepo->paginate($limit, $page, array_merge([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ], $extra), $order, $user);
    }

    public function getPresensiById(string $presensiId): ?Presensi
    {
        return $this->presensiRepo->findById($presensiId);
    }

    public function getTodayList(int $limit = 10, int $page = 1, array $filters = [], ?User $user = null)
    {
        return $this->presensiRepo->todayPaginate($limit, $page, $filters, $user);
    }

    public function getTodayStats(?User $user = null): array
    {
        return $this->presensiRepo->todayStats($user);
    }

    public function getPengajuan(string $jenis, int $limit = 10, int $page = 1, array $extra = [], ?User $user = null)
    {
        return $this->presensiRepo->paginateByCatatan(strtoupper($jenis), $limit, $page, $extra, $user);
    }

    public function catatPengajuan(int|string $pesertaId, string $tanggal, string $jenis, ?string $keterangan = null, ?User $user = null): Presensi
    {
        $jenis = strtoupper($jenis);
        if (! in_array($jenis, ['IZIN', 'SAKIT', 'ALPA'], true)) {
            throw new \Exception('Jenis pengajuan tidak valid', 422);
        }

        $peserta = PesertaMagang::find($pesertaId);
        if (! $peserta) {
            throw new \Exception('Peserta tidak ditemukan', 404);
        }

        if ($user && $user->role === User::ROLE_PEMBIMBING && $peserta->pembimbing_user_id !== $user->id) {
            throw new \Exception('Anda tidak memiliki izin untuk peserta ini', 403);
        }

        $date = Carbon::parse($tanggal)->startOfDay();

        // 0. Tanggal libur tidak butuh pengajuan izin/sakit/alpa (konsisten dengan presensi masuk/keluar)
        if ($this->hariKerja->isLibur($date)) {
            $alasan = $this->hariKerja->alasan($date) ?: 'Hari libur';

            throw new \Exception('Tanggal '.$date->format('d/m/Y').' adalah hari libur ('.$alasan.'), pengajuan '.$jenis.' tidak diperlukan', 422);
        }

        // 1. Cek apakah sudah ada check-in nyata (bukan pengajuan) di tanggal tersebut
        $existing = Presensi::where('peserta_id', $pesertaId)
            ->whereDate('waktu_in', $date)
            ->get();

        foreach ($existing as $row) {
            $cat = (string) ($row->catatan_masuk ?? $row->catatan ?? '');
            $isOtherPengajuan = str_starts_with(strtoupper($cat), 'IZIN|') ||
                                str_starts_with(strtoupper($cat), 'SAKIT|') ||
                                str_starts_with(strtoupper($cat), 'ALPA|');

            if (! $isOtherPengajuan) {
                throw new \Exception('Peserta sudah check-in hari ini, tidak bisa mencatat pengajuan', 422);
            }

            if (str_starts_with(strtoupper($cat), $jenis.'|')) {
                throw new \Exception('Pengajuan '.$jenis.' untuk tanggal ini sudah ada', 422);
            }
        }

        return $this->presensiRepo->create([
            'peserta_id' => $pesertaId,
            'waktu_in' => $date,
            'status' => $jenis, // Menggunakan $jenis langsung (IZIN, SAKIT, atau ALPA)
            'catatan' => $jenis.'|Menunggu|'.($keterangan ?: '-'),
            'catatan_masuk' => $jenis.'|Menunggu|'.($keterangan ?: '-'),
            'catatan_keluar' => null,
        ]);
    }

    public function hapusPengajuan(string $id, ?User $user = null): bool
    {
        $presensi = $this->presensiRepo->findById($id);
        if (! $presensi) {
            return false;
        }

        if ($user && $user->role === User::ROLE_PEMBIMBING && $presensi->peserta?->pembimbing_user_id !== $user->id) {
            throw new \Exception('Anda tidak memiliki izin untuk peserta ini', 403);
        }

        $cat = (string) ($presensi->catatan_masuk ?? $presensi->catatan ?? '');
        if (! str_contains($cat, '|Menunggu|')) {
            throw new \Exception('Hanya pengajuan berstatus Menunggu yang dapat dihapus', 422);
        }

        return $presensi->delete();
    }

    public function putusanPengajuan(string $id, string $putusan, ?User $user = null): bool
    {
        $presensi = $this->presensiRepo->findById($id);
        if (! $presensi || ! str_contains((string) $presensi->catatan, '|')) {
            return false;
        }

        if ($user && $user->role === User::ROLE_PEMBIMBING && $presensi->peserta?->pembimbing_user_id !== $user->id) {
            throw new \Exception('Anda tidak memiliki izin untuk peserta ini', 403);
        }

        if (! in_array($putusan, ['Disetujui', 'Ditolak', 'Menunggu'], true)) {
            throw new \Exception('Putusan tidak valid', 422);
        }
        $parts = explode('|', (string) $presensi->catatan, 3);
        $parts[1] = $putusan;

        $status = $parts[0]; // Ambil jenis dari IZIN|SAKIT|ALPA

        return $this->presensiRepo->update($id, [
            'catatan' => implode('|', $parts),
            'catatan_masuk' => implode('|', $parts),
            'status' => $putusan === 'Disetujui' ? $status : ($putusan === 'Ditolak' ? 'ALPA' : $status),
        ]);
    }

    public function getLaporanLengkap(string $pesertaId, string $startDate, string $endDate): array
    {
        $peserta = PesertaMagang::find($pesertaId);
        if (! $peserta) {
            return ['peserta' => null, 'rows' => [], 'summary' => []];
        }

        $periodeMulai = $peserta->periode_mulai ? Carbon::parse($peserta->periode_mulai)->startOfDay() : null;
        $periodeSelesai = $peserta->periode_selesai ? Carbon::parse($peserta->periode_selesai)->endOfDay() : null;

        $start = Carbon::parse($startDate)->startOfDay()->setTimezone('Asia/Jakarta');
        $end = Carbon::parse($endDate)->endOfDay()->setTimezone('Asia/Jakarta');

        $rangeStart = $start->copy();
        $rangeEnd = $end->copy();
        if ($periodeMulai && $periodeMulai->gt($rangeStart)) {
            $rangeStart = $periodeMulai->copy();
        }
        if ($periodeSelesai && $periodeSelesai->lt($rangeEnd)) {
            $rangeEnd = $periodeSelesai->copy();
        }

        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        if ($today->lt($rangeEnd)) {
            $rangeEnd = $today->copy();
        }

        $presensiMap = [];
        foreach (Presensi::where('peserta_id', $pesertaId)
            ->whereBetween('waktu_in', [$rangeStart, $rangeEnd])
            ->get() as $p) {
            $tgl = Carbon::parse($p->waktu_in)->setTimezone('Asia/Jakarta')->toDateString();
            $presensiMap[$tgl] = $p;
        }

        $pengajuanMap = [];
        foreach (Presensi::where('peserta_id', $pesertaId)
            ->whereBetween('waktu_in', [$rangeStart, $rangeEnd])
            ->where(function ($q) {
                $q->where('catatan_masuk', 'LIKE', 'IZIN|Disetujui|%')
                    ->orWhere('catatan_masuk', 'LIKE', 'SAKIT|Disetujui|%');
            })
            ->get() as $p) {
            $tgl = Carbon::parse($p->waktu_in)->setTimezone('Asia/Jakarta')->toDateString();
            $pengajuanMap[$tgl] = $p;
        }

        $rows = [];
        $summary = [
            'total_kerja' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
            'belum_keluar' => 0,
        ];

        $cursor = $rangeStart->copy();
        while ($cursor->lte($rangeEnd)) {
            $tgl = $cursor->toDateString();
            $isLibur = $cursor->isWeekend()
                || HariLibur::whereDate('tanggal', $tgl)->where('is_active', true)->exists();

            if (! $isLibur) {
                $summary['total_kerja']++;
                $row = ['tanggal' => $tgl];

                if (isset($presensiMap[$tgl])) {
                    $p = $presensiMap[$tgl];
                    $row = array_merge($row, [
                        'id' => $p->id,
                        'waktu_in' => $p->waktu_in,
                        'waktu_out' => $p->waktu_out,
                        'status' => $p->status,
                        'catatan_masuk' => $p->catatan_masuk,
                        'catatan' => $p->catatan,
                        'foto_in' => $p->foto_in,
                        'is_terlambat' => $p->is_terlambat,
                        'is_pulang_cepat' => $p->is_pulang_cepat,
                        'sumber' => 'presensi',
                    ]);
                    $label = $this->labelStatusLengkap($p);
                    match ($label) {
                        'Hadir' => $summary['hadir']++,
                        'Terlambat' => $summary['terlambat']++,
                        'Izin' => $summary['izin']++,
                        'Sakit' => $summary['sakit']++,
                        'Alpa' => $summary['alpa']++,
                        'Belum Check-out' => null,
                        default => null,
                    };
                    if (is_null($p->waktu_out)) {
                        $summary['belum_keluar']++;
                    }
                } elseif (isset($pengajuanMap[$tgl])) {
                    $p = $pengajuanMap[$tgl];
                    $isIzin = str_starts_with((string) $p->catatan_masuk, 'IZIN|');
                    $row = array_merge($row, [
                        'id' => $p->id,
                        'waktu_in' => null,
                        'waktu_out' => null,
                        'status' => $isIzin ? 'izin' : 'sakit',
                        'catatan_masuk' => $p->catatan_masuk,
                        'catatan' => $p->catatan,
                        'foto_in' => null,
                        'is_terlambat' => false,
                        'is_pulang_cepat' => false,
                        'sumber' => 'pengajuan',
                    ]);
                    if ($isIzin) {
                        $summary['izin']++;
                    } else {
                        $summary['sakit']++;
                    }
                } else {
                    $row = array_merge($row, [
                        'waktu_in' => null,
                        'waktu_out' => null,
                        'status' => 'alpa',
                        'catatan_masuk' => 'ALPA|Menunggu|-',
                        'catatan' => 'ALPA|Menunggu|-',
                        'foto_in' => null,
                        'is_terlambat' => false,
                        'is_pulang_cepat' => false,
                        'sumber' => 'alpa',
                    ]);
                    $summary['alpa']++;
                }
                $rows[] = $row;
            }
            $cursor->addDay();
        }

        usort($rows, fn ($a, $b) => $a['tanggal'] <=> $b['tanggal']);

        $summary['persen'] = $summary['total_kerja'] > 0
            ? round(($summary['hadir'] / $summary['total_kerja']) * 100)
            : 0;

        return [
            'peserta' => $peserta,
            'rows' => $rows,
            'summary' => $summary,
        ];
    }

    protected function labelStatusLengkap($p): string
    {
        $catatan = (string) ($p->catatan_masuk ?? $p->catatan ?? '');
        if (str_starts_with($catatan, 'IZIN|')) {
            return 'Izin';
        }
        if (str_starts_with($catatan, 'SAKIT|')) {
            return 'Sakit';
        }
        if (str_starts_with($catatan, 'ALPA|')) {
            return 'Alpa';
        }
        if ($p->is_terlambat === true || $p->status === 'terlambat' || str_starts_with($catatan, 'Terlambat')) {
            return 'Terlambat';
        }
        if ($p->status === 'masuk' || $p->status === 'keluar') {
            if (is_null($p->waktu_out)) {
                return 'Belum Check-out';
            }

            return 'Hadir';
        }

        return '-';
    }
}
