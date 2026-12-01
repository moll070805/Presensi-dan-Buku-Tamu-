<?php

namespace App\Repositories;

use App\Models\PesertaMagang;
use App\Models\WajahPeserta;

class FaceRepository
{
    public function create(array $data): WajahPeserta
    {
        return WajahPeserta::create($data);
    }

    public function findByPesertaId(int|string $pesertaId)
    {
        return WajahPeserta::where('peserta_id', $pesertaId)
            ->orderBy('wajah_id', 'desc')
            ->get();
    }

    public function findPrimaryFace(int|string $pesertaId): ?WajahPeserta
    {
        return WajahPeserta::where('peserta_id', $pesertaId)->first();
    }

    public function findById(int|string $id): ?WajahPeserta
    {
        return WajahPeserta::where('wajah_id', $id)->first();
    }

    public function update(int|string $id, array $data): bool
    {
        $face = WajahPeserta::where('wajah_id', $id)->first();
        if (! $face) {
            return false;
        }

        return $face->update($data);
    }

    public function delete(int|string $id): bool
    {
        return WajahPeserta::where('wajah_id', $id)->delete() > 0;
    }

    public function deleteByPesertaId(int|string $pesertaId): bool
    {
        return WajahPeserta::where('peserta_id', $pesertaId)->delete() > 0;
    }

    public function getAllActiveEmbeddings()
    {
        return WajahPeserta::whereHas('peserta', function ($query) {
            $query->where('status', PesertaMagang::STATUS_AKTIF)
                ->where('verified', true);
        })
            ->with('peserta')
            ->get();
    }

    public function setPrimaryFace(int|string $pesertaId, int|string $faceId): bool
    {
        return WajahPeserta::where('wajah_id', $faceId)
            ->where('peserta_id', $pesertaId)
            ->exists();
    }
}
