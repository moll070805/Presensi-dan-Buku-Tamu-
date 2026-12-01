<?php

namespace App\Repositories;

use App\Models\TamuFaceData;

class TamuFaceRepository
{
    public function create(array $data): TamuFaceData
    {
        return TamuFaceData::create($data);
    }

    public function findByTamuId(string $tamuId)
    {
        return TamuFaceData::where('tamu_id', $tamuId)
            ->orderBy('is_primary', 'desc')
            ->get();
    }

    public function findById(string $id): ?TamuFaceData
    {
        return TamuFaceData::find($id);
    }

    public function delete(string $id): bool
    {
        return TamuFaceData::destroy($id) > 0;
    }

    public function getAllEmbeddings()
    {
        return TamuFaceData::with('tamu')->get();
    }

    public function setPrimaryFace(string $tamuId, string $faceId): bool
    {
        TamuFaceData::where('tamu_id', $tamuId)
            ->where('is_primary', true)
            ->update(['is_primary' => false]);

        return TamuFaceData::where('id', $faceId)
            ->where('tamu_id', $tamuId)
            ->update(['is_primary' => true]) > 0;
    }
}
