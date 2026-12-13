<?php

namespace App\Repositories;

use App\Models\Presensi;
use Carbon\Carbon;

class PresensiRepository
{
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

    public function paginate(int $limit = 10, int $page = 1, array $filters = [], string $order = 'desc')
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

        return $query->orderBy('waktu_in', $order === 'asc' ? 'asc' : 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function paginateByCatatan(string $jenis, int $limit = 10, int $page = 1, array $filters = [])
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

        return $query->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function todayPaginate(int $limit = 10, int $page = 1, array $filters = [])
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

        return $query->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function todayStats(): array
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        $base = Presensi::whereBetween('waktu_in', [$today, $tomorrow]);

        return [
            'total' => (clone $base)->count(),
            'masuk' => (clone $base)->where('status', Presensi::STATUS_MASUK)->where('catatan_masuk', 'NOT LIKE', '%|%')->count(),
            'terlambat' => (clone $base)->where(function ($q) {
                $q->where('status', Presensi::STATUS_TERLAMBAT)
                    ->orWhere('catatan_masuk', 'LIKE', 'Terlambat%');
            })->count(),
            'keluar' => (clone $base)->whereNotNull('waktu_out')->count(),
            'izin' => (clone $base)->where('catatan_masuk', 'LIKE', 'IZIN|%')->count(),
            'sakit' => (clone $base)->where('catatan_masuk', 'LIKE', 'SAKIT|%')->count(),
            'alpa' => (clone $base)->where('catatan_masuk', 'LIKE', 'ALPA|%')->count(),
            'pulang_cepat' => (clone $base)->where(function ($q) {
                $q->where('is_pulang_cepat', true)
                    ->orWhere('catatan_keluar', 'LIKE', 'Pulang cepat%');
            })->count(),
        ];
    }
}
