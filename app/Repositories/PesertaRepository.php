<?php

namespace App\Repositories;

use App\Models\CaptureWajahAbsensi;
use App\Models\IdentitasHikvision;
use App\Models\LoginLog;
use App\Models\PesertaMagang;
use App\Models\Presensi;
use App\Models\User;
use App\Models\WajahPeserta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PesertaRepository
{
    public function create(array $data): PesertaMagang
    {
        return PesertaMagang::create($data);
    }

    public function findByUserId(string $userId): ?PesertaMagang
    {
        $with = PesertaMagang::hasPembimbingCol() ? ['user', 'pembimbing', 'agama', 'wajah', 'identitas'] : ['user', 'agama', 'wajah', 'identitas'];

        return PesertaMagang::where('user_id', $userId)->with($with)->first();
    }

    public function findByNim(string $nim): ?PesertaMagang
    {
        return PesertaMagang::where('nim', $nim)->first();
    }

    public function findById(int|string $id): ?PesertaMagang
    {
        $with = PesertaMagang::hasPembimbingCol() ? ['user', 'wajah', 'identitas', 'pembimbing', 'agama', 'captures'] : ['user', 'wajah', 'identitas', 'agama', 'captures'];

        return PesertaMagang::with($with)
            ->where('peserta_id', $id)->first();
    }

    public function update(int|string $id, array $data): bool
    {
        $peserta = PesertaMagang::where('peserta_id', $id)->first();
        if (! $peserta) {
            return false;
        }

        return $peserta->update($data);
    }

    public function delete(int|string $id): bool
    {
        $peserta = PesertaMagang::where('peserta_id', $id)->first();
        if (! $peserta) {
            return false;
        }

        return DB::transaction(function () use ($peserta) {
            $pid = $peserta->peserta_id;
            $userId = $peserta->user_id;

            IdentitasHikvision::where('peserta_id', $pid)->delete();

            $wajah = WajahPeserta::where('peserta_id', $pid)->first();
            if ($wajah) {
                foreach (['foto_wajah_depan', 'foto_wajah_kiri', 'foto_wajah_kanan'] as $col) {
                    if ($wajah->{$col}) {
                        Storage::disk('public')->delete($wajah->{$col});
                    }
                }
                $wajah->delete();
            }

            $captures = CaptureWajahAbsensi::where('peserta_id', $pid)->get();
            foreach ($captures as $cap) {
                if ($cap->file_path) {
                    Storage::disk('public')->delete($cap->file_path);
                }
            }
            CaptureWajahAbsensi::where('peserta_id', $pid)->delete();

            $presensis = Presensi::where('peserta_id', $pid)->get();
            foreach ($presensis as $p) {
                foreach (['foto_in', 'foto_out'] as $col) {
                    if ($p->{$col}) {
                        Storage::disk('public')->delete($p->{$col});
                    }
                }
            }
            Presensi::where('peserta_id', $pid)->delete();

            foreach (['foto_profil', 'foto_ktp'] as $col) {
                if ($peserta->{$col}) {
                    Storage::disk('public')->delete($peserta->{$col});
                }
            }

            $peserta->delete();

            if ($userId) {
                if (Schema::hasTable('login_log')) {
                    LoginLog::where('user_id', $userId)->delete();
                }
                $user = User::find($userId);
                if ($user) {
                    $user->delete();
                }
            }

            return true;
        });
    }

    public function findByNimOrEmail(string $search): ?PesertaMagang
    {
        return PesertaMagang::where('nim', $search)
            ->orWhereHas('user', function ($query) use ($search) {
                $query->where('email', $search);
            })
            ->first();
    }

    public function paginate(int $limit = 10, int $page = 1, array $filters = [])
    {
        $query = PesertaMagang::with(PesertaMagang::hasPembimbingCol() ? ['user', 'pembimbing', 'identitas'] : ['user', 'identitas']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['verified'])) {
            $query->where('verified', $filters['verified']);
        }

        if (! empty($filters['pembimbing_id']) && PesertaMagang::hasPembimbingCol()) {
            $query->where('pembimbing_user_id', $filters['pembimbing_id']);
        }

        if (! empty($filters['bidang'])) {
            $query->where('bidang_magang', $filters['bidang']);
        }

        if (! empty($filters['instansi'])) {
            $query->where('nama_lembaga', 'LIKE', '%'.$filters['instansi'].'%');
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                    ->orWhere('nim', 'LIKE', "%{$search}%")
                    ->orWhere('bidang_magang', 'LIKE', "%{$search}%")
                    ->orWhere('program_studi', 'LIKE', "%{$search}%")
                    ->orWhere('nama_lembaga', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
    }

    public function getActivePeserta()
    {
        return PesertaMagang::where('status', PesertaMagang::STATUS_AKTIF)
            ->where('verified', true)
            ->with(['wajah', 'identitas'])
            ->get();
    }

    public function counts(): array
    {
        return [
            'total' => PesertaMagang::count(),
            'pending' => PesertaMagang::where('verified', false)->count(),
            'aktif' => PesertaMagang::where('status', PesertaMagang::STATUS_AKTIF)->where('verified', true)->count(),
        ];
    }
}
