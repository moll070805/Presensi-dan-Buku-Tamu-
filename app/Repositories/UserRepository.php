<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserRepository
{
    public function create(array $data): User
    {
        $data['password'] = Hash::make($data['password']);

        return User::create($data);
    }

    public function findByUsername(string $username): ?User
    {
        return User::where('username', $username)->first();
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function findById(string $id): ?User
    {
        return User::find($id)?->load('peserta', 'pegawai');
    }

    public function update(string $id, array $data): bool
    {
        $user = User::find($id);
        if (! $user) {
            return false;
        }

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        return $user->update($data);
    }

    public function delete(string $id): bool
    {
        return User::destroy($id) > 0;
    }

    public function paginate(int $limit = 10, int $page = 1, array $filters = [])
    {
        $query = User::query();

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('username', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('nama_lengkap', 'LIKE', "%{$search}%");
            });
        }

        return $query->with('peserta', 'pegawai')
            ->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function setActive(string $id, bool $active): bool
    {
        $user = User::find($id);
        if (! $user) {
            return false;
        }

        return $user->update(['is_active' => $active]);
    }
}
