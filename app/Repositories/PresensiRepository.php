<?php

namespace App\Repositories;

use App\Models\Presensi;
use App\Models\User;
use App\Services\KabidBidangResolver;
use Carbon\Carbon;
use Illuminate\Support\Str;

class PresensiRepository
{
    protected KabidBidangResolver $kabidBidangResolver;

    public function __construct(KabidBidangResolver $kabidBidangResolver)
    {
        $this->kabidBidangResolver = $kabidBidangResolver;
    }

    protected function applyKabidFilter($query, User $user): void
    {
        if ($user->role === User::ROLE_KABID) {
            $bidang = $this->kabidBidangResolver->getBidangForUser($user);
            if ($bidang) {
                $query->whereHas('peserta', function ($q) use ($bidang) {
                    $q->where('bidang_magang', $bidang)
                        ->orWhere('bidang_magang', 'LIKE', "%{$bidang}%");
                });
            }
        }
    }

    public function create(array $data): Presensi
    {
        return Presensi::create($data);
    }

    public function findById(string $id): ?Presensi
    {
        return Presensi::with(['peserta', 'camera', 'wajah'])->find($id);
    }

    public function update(string $id, array $data): bool
    {
        $presensi = Presensi::find($id);
        if (! $presensi) {
            return false;
        }

        return $presensi->update($data);
    }

    public function findByPesertaId(int|string $pesertaId, int $limit = 10, int $page = 1)
    {
        return Presensi::where('peserta_id', $pesertaId)
            ->with('peserta')
            ->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function findTodayByPeserta(int|string $pesertaId)
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        return Presensi::where('peserta_id', $pesertaId)
            ->whereBetween('waktu_in', [$today, $tomorrow])
            ->orderBy('waktu_in', 'asc')
            ->get();
    }

    public function findOpenByPeserta(int|string $pesertaId, ?Carbon $at = null): ?Presensi
    {
        $at = $at ?? Carbon::now();

        return Presensi::where('peserta_id', $pesertaId)
            ->whereNull('waktu_out')
            ->whereBetween('waktu_in', [$at->copy()->startOfDay(), $at->copy()->endOfDay()])
            ->orderBy('waktu_in', 'desc')
            ->first();
    }

    public function findTodayCheckin(int|string $pesertaId): ?Presensi
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        return Presensi::where('peserta_id', $pesertaId)
            ->whereBetween('waktu_in', [$today, $tomorrow])
            ->whereNull('waktu_out')
            ->first();
    }

    public function findClosedToday(int|string $pesertaId, ?Carbon $at = null): ?Presensi
    {
        $at = $at ?? Carbon::now();

        return Presensi::where('peserta_id', $pesertaId)
            ->whereBetween('waktu_in', [$at->copy()->startOfDay(), $at->copy()->endOfDay()])
            ->whereNotNull('waktu_out')
            ->orderBy('waktu_out', 'desc')
            ->first();
    }

    public function paginate(int $limit = 10, int $page = 1, array $filters = [], string $order = 'desc', ?User $user = null)
    {
        $query = Presensi::with(['peserta' => function ($q) {
            $q->with('pembimbing.pegawai');
        }]);

        if (isset($filters['peserta_id'])) {
            $query->where('peserta_id', $filters['peserta_id']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('waktu_in', [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay(),
            ]);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['bidang'])) {
            $bidang = $filters['bidang'];
            $query->whereHas('peserta', function ($q) use ($bidang) {
                $q->where('bidang_magang', $bidang);
            });
        }

        if (! empty($filters['instansi'])) {
            $instansi = $filters['instansi'];
            $query->whereHas('peserta', function ($q) use ($instansi) {
                $q->where('nama_lembaga', 'LIKE', "%{$instansi}%");
            });
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('peserta', function ($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                    ->orWhere('nim', 'LIKE', "%{$search}%");
            });
        }

        // Apply Kabid filter if user is Kabid
        if ($user) {
            $this->applyKabidFilter($query, $user);
        }

        return $query->orderBy('waktu_in', $order === 'asc' ? 'asc' : 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function paginateByCatatan(string $jenis, int $limit = 10, int $page = 1, array $filters = [], ?User $user = null)
    {
        $query = Presensi::with('peserta');

        if (! empty($filters['status']) && ! in_array(strtolower($filters['status']), ['all', 'semua'], true)) {
            $status = ucfirst(strtolower($filters['status']));
            $query->where('catatan_masuk', 'LIKE', $jenis.'|'.$status.'|%');
        } elseif (! empty($filters['status'])) {
            $query->where(function ($q) use ($jenis) {
                $q->where('catatan_masuk', 'LIKE', $jenis.'|Menunggu|%')
                    ->orWhere('catatan_masuk', 'LIKE', $jenis.'|Disetujui|%')
                    ->orWhere('catatan_masuk', 'LIKE', $jenis.'|Ditolak|%');
            });
        } else {
            $query->where('catatan_masuk', 'LIKE', $jenis.'|Menunggu|%');
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('waktu_in', [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay(),
            ]);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('peserta', function ($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                    ->orWhere('nim', 'LIKE', "%{$search}%");
            });
        }

        if (! empty($filters['pembimbing_id'])) {
            $pId = $filters['pembimbing_id'];
            $query->whereHas('peserta', function ($q) use ($pId) {
                $q->where('pembimbing_user_id', $pId);
            });
        }

        // Apply Kabid filter if user is Kabid
        if ($user) {
            $this->applyKabidFilter($query, $user);
        }

        return $query->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function todayPaginate(int $limit = 10, int $page = 1, array $filters = [], ?User $user = null)
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        $query = Presensi::with('peserta')
            ->whereBetween('waktu_in', [$today, $tomorrow]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['peserta_ids'])) {
            $query->whereIn('peserta_id', $filters['peserta_ids']);
        }

        // Apply Kabid filter if user is Kabid
        if ($user) {
            $this->applyKabidFilter($query, $user);
        }

        return $query->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function todayStats(?User $user = null): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $tomorrow = Carbon::tomorrow('Asia/Jakarta');

        $base = Presensi::whereBetween('waktu_in', [$today, $tomorrow]);

        // Apply Kabid filter if user is Kabid
        if ($user) {
            $this->applyKabidFilter($base, $user);
        }

        // Get all presensi records for today to avoid multiple queries and ensure consistent counts
        $records = (clone $base)->get();

        $masuk = 0;
        $terlambat = 0;
        $izin = 0;
        $sakit = 0;
        $alpa = 0;
        $keluar = 0;
        $pulangCepat = 0;

        foreach ($records as $record) {
            $catatanMasuk = $record->catatan_masuk ?? '';
            $catatanKeluar = $record->catatan_keluar ?? '';
            $status = $record->status;
            $hasWaktuOut = ! is_null($record->waktu_out);

            // Determine status based on catatan_masuk first (highest priority)
            if (Str::startsWith($catatanMasuk, 'IZIN|')) {
                $izin++;
            } elseif (Str::startsWith($catatanMasuk, 'SAKIT|')) {
                $sakit++;
            } elseif (Str::startsWith($catatanMasuk, 'ALPA|')) {
                $alpa++;
            } elseif (Str::startsWith($catatanMasuk, 'TERLAMBAT|') || $status === 'terlambat') {
                $terlambat++;
            } elseif ($hasWaktuOut = ! is_null($record->waktu_out)) {
                // Sudah check-out, cek apakah pulang cepat
                if ($record->is_pulang_cepat || Str::startsWith($catatanKeluar, 'Pulang cepat%')) {
                    $pulangCepat++;
                }
                // Masih dihitung hadir karena sudah check-in dan check-out
                $masuk++;
            } elseif ($status === 'masuk' || $status === 'keluar') {
                // Check-in tapi belum check-out
                $masuk++;
            } else {
                // Fallback: jika status tidak dikenal tapi ada waktu_in
                $masuk++;
            }
        }

        $hadir = $masuk + $terlambat;
        $keluar = $keluar; // Sudah dihitung di loop

        return [
            'total' => $records->count(),
            'masuk' => $masuk,
            'terlambat' => $terlambat,
            'keluar' => $keluar,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpa' => $alpa,
            'pulang_cepat' => $pulangCepat,
        ];
    }
}
