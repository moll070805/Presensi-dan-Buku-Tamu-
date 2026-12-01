<?php

namespace App\Repositories;

use App\Models\Tamu;

class TamuRepository
{
    public function create(array $data): Tamu
    {
        return Tamu::create($data);
    }

    public function findById(string $id): ?Tamu
    {
        return Tamu::with(['kunjungans', 'faceData'])->find($id);
    }

    public function findByNoTelp(string $noTelp): ?Tamu
    {
        return Tamu::where('no_telp', $noTelp)->first();
    }

    public function findByEmail(string $email): ?Tamu
    {
        return Tamu::where('email', $email)->first();
    }

    public function update(string $id, array $data): bool
    {
        $tamu = Tamu::find($id);
        if (! $tamu) {
            return false;
        }

        return $tamu->update($data);
    }

    public function delete(string $id): bool
    {
        return Tamu::destroy($id) > 0;
    }

    public function paginate(int $limit = 10, int $page = 1, ?string $search = null)
    {
        $query = Tamu::with('faceData');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                    ->orWhere('instansi', 'LIKE', "%{$search}%")
                    ->orWhere('no_telp', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function findOrCreate(array $data): Tamu
    {
        // Try to find by no_telp
        $tamu = $this->findByNoTelp($data['no_telp']);

        if (! $tamu && isset($data['email'])) {
            $tamu = $this->findByEmail($data['email']);
        }

        if (! $tamu) {
            $tamu = $this->create($data);
        }

        return $tamu;
    }
}
