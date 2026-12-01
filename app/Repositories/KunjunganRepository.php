<?php

namespace App\Repositories;

use App\Models\Kunjungan;
use App\Models\User;
use Carbon\Carbon;

class KunjunganRepository
{
    protected function attachPetugas($kunjungans): void
    {
        $items = $kunjungans instanceof \Traversable ? iterator_to_array($kunjungans) : (is_array($kunjungans) ? $kunjungans : [$kunjungans]);
        $ids = collect($items)->map(fn ($k) => $k->user_id)->filter()->unique()->values()->all();
        if (empty($ids)) {
            return;
        }
        $users = User::whereIn('id', $ids)->get(['id', 'username', 'email', 'role'])->keyBy('id');
        foreach ($items as $k) {
            $k->setRelation('petugas', $k->user_id ? ($users[$k->user_id] ?? null) : null);
        }
    }

    public function create(array $data): Kunjungan
    {
        $kunjungan = Kunjungan::create($data);
        $kunjungan->load('tamu');
        $this->attachPetugas($kunjungan);

        return $kunjungan;
    }

    public function findById(string $id): ?Kunjungan
    {
        $kunjungan = Kunjungan::with(['tamu', 'tamu.faceData'])->find($id);
        if ($kunjungan) {
            $this->attachPetugas($kunjungan);
        }

        return $kunjungan;
    }

    public function update(string $id, array $data): bool
    {
        $kunjungan = Kunjungan::find($id);
        if (! $kunjungan) {
            return false;
        }

        return $kunjungan->update($data);
    }

    public function findByTamuId(string $tamuId, int $limit = 10, int $page = 1)
    {
        return Kunjungan::where('tamu_id', $tamuId)
            ->with(['tamu', 'tamu.faceData'])
            ->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function findOpenByTamuId(string $tamuId)
    {
        return Kunjungan::where('tamu_id', $tamuId)
            ->whereNull('waktu_out')
            ->orderBy('waktu_in', 'desc')
            ->first();
    }

    public function findLastFormByTamuId(string $tamuId)
    {
        return Kunjungan::where('tamu_id', $tamuId)
            ->where(function ($q) {
                $q->whereNull('kamera_asal')->orWhere('kamera_asal', '!=', 'cctv');
            })
            ->orderBy('waktu_in', 'desc')
            ->first();
    }

    public function paginate(int $limit = 10, int $page = 1, array $filters = [])
    {
        $query = Kunjungan::with(['tamu', 'tamu.faceData']);

        if (isset($filters['tamu_id'])) {
            $query->where('tamu_id', $filters['tamu_id']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('waktu_in', [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay(),
            ]);
        }

        if (isset($filters['is_active'])) {
            if ($filters['is_active']) {
                $query->whereNull('waktu_out');
            } else {
                $query->whereNotNull('waktu_out');
            }
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('tujuan', 'LIKE', "%{$search}%")
                    ->orWhere('bertemu', 'LIKE', "%{$search}%")
                    ->orWhereHas('tamu', function ($t) use ($search) {
                        $t->where('nama', 'LIKE', "%{$search}%")
                            ->orWhere('instansi', 'LIKE', "%{$search}%")
                            ->orWhere('no_telp', 'LIKE', "%{$search}%");
                    });
            });
        }

        $paginator = $query->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
        $this->attachPetugas($paginator->items());

        return $paginator;
    }

    public function todayPaginate(int $limit = 10, int $page = 1)
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        $paginator = Kunjungan::with(['tamu', 'tamu.faceData'])
            ->whereBetween('waktu_in', [$today, $tomorrow])
            ->orderBy('waktu_in', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
        $this->attachPetugas($paginator->items());

        return $paginator;
    }

    public function todayStats(): array
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();
        $yesterday = (clone $today)->subDay();

        $base = Kunjungan::whereBetween('waktu_in', [$today, $tomorrow]);

        return [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->whereNull('waktu_out')->count(),
            'diff_yesterday' => (clone $base)->count() - Kunjungan::whereBetween('waktu_in', [$yesterday, $today])->count(),
            'with_appointment' => (clone $base)->whereNotNull('bertemu')->where('bertemu', '!=', '')->count(),
        ];
    }

    public function getActiveToday()
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        return Kunjungan::whereBetween('waktu_in', [$today, $tomorrow])
            ->whereNull('waktu_out')
            ->with(['tamu', 'tamu.faceData'])
            ->get();
    }
}
