<?php

namespace App\Services;

use App\Models\User;
use App\Models\Pegawai;
use App\Models\UnitOrganisasi;
use App\Models\PesertaMagang;

class KabidBidangResolver
{
    public function resolve(User $user): ?string
    {
        if ($user->role !== User::ROLE_KABID) {
            return null;
        }

        if (! $user->pegawai_id) {
            return null;
        }

        $pegawai = Pegawai::with('unit')->find($user->pegawai_id);
        if (! $pegawai || ! $pegawai->unit_organisasi_id) {
            return null;
        }

        $unit = UnitOrganisasi::find($pegawai->unit_organisasi_id);
        if (! $unit) {
            return null;
        }

        return $unit->nama_unit;
    }

    public function getBidangForUser(User $user): ?string
    {
        $bidang = $this->resolve($user);
        
        if (! $bidang) {
            return null;
        }

        return $this->normalizeBidang($bidang);
    }

    protected function normalizeBidang(string $bidang): string
    {
        $normalized = trim($bidang);
        
        $aliases = [
            'Bidang Teknologi Informasi dan Komunikasi' => 'Teknologi Informasi',
            'Bidang Teknologi Informasi' => 'Teknologi Informasi',
            'Bidang Komunikasi dan Informatika' => 'Teknologi Informasi',
            'Bidang Persandian' => 'Persandian',
            'Bidang Persandian dan Komunikasi' => 'Persandian',
            'Bidang Administrasi Umum' => 'Administrasi Umum',
            'Bidang Perencanaan' => 'Perencanaan',
            'Bidang Keuangan' => 'Keuangan',
            'Bidang Sumber Daya Manusia' => 'SDM',
            'Bidang SDM' => 'SDM',
        ];

        return $aliases[$normalized] ?? $normalized;
    }

    public function applyBidangFilter($query, User $user): void
    {
        $bidang = $this->getBidangForUser($user);
        
        if ($bidang) {
            $query->where(function ($q) use ($bidang) {
                $q->where('bidang_magang', $bidang)
                  ->orWhere('bidang_magang', 'LIKE', "%{$bidang}%");
            });
        }
    }

    public function hasBidangAccess(User $user): bool
    {
        return $this->getBidangForUser($user) !== null;
    }
}