<?php

namespace App\Services;

use App\Models\TamuFaceData;
use App\Models\WajahPeserta;
use App\Repositories\FaceRepository;
use App\Repositories\PesertaRepository;
use App\Repositories\TamuFaceRepository;
use App\Repositories\TamuRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FaceService
{
    protected $faceRepo;

    protected $pesertaRepo;

    protected $tamuFaceRepo;

    protected $tamuRepo;

    protected $faceServiceUrl;

    protected $threshold;

    public function __construct(
        FaceRepository $faceRepo,
        PesertaRepository $pesertaRepo,
        ?TamuFaceRepository $tamuFaceRepo = null,
        ?TamuRepository $tamuRepo = null
    ) {
        $this->faceRepo = $faceRepo;
        $this->pesertaRepo = $pesertaRepo;
        $this->tamuFaceRepo = $tamuFaceRepo;
        $this->tamuRepo = $tamuRepo;
        $this->faceServiceUrl = config('face.service_url', 'http://127.0.0.1:5001');
        $this->threshold = config('face.threshold', 0.6);
    }

    public function registerFace(int|string $pesertaId, $file, bool $isPrimary = false): ?array
    {
        $peserta = $this->pesertaRepo->findById($pesertaId);
        if (! $peserta) {
            return null;
        }

        $extension = $file->getClientOriginalExtension();
        $filename = 'faces/'.$pesertaId.'_'.Str::random(10).'.'.$extension;
        $path = Storage::disk('public')->putFileAs('', $file, $filename);

        $response = Http::attach(
            'image', file_get_contents($file->getRealPath()), 'face.jpg'
        )->post($this->faceServiceUrl.'/extract');

        if (! $response->successful()) {
            Storage::disk('public')->delete($path);
            throw new \Exception('Face extraction failed: '.$response->body());
        }

        $embedding = $response->json('embedding');

        if (! $embedding || count($embedding) < 128) {
            Storage::disk('public')->delete($path);
            throw new \Exception('Invalid face embedding extracted');
        }

        $wajah = WajahPeserta::where('peserta_id', $pesertaId)->first();
        if ($wajah) {
            if ($wajah->foto_wajah_depan) {
                Storage::disk('public')->delete($wajah->foto_wajah_depan);
            }
            $wajah->update([
                'foto_wajah_depan' => $path,
                'face_embedding' => $embedding,
                'embedding_model' => $response->json('model'),
            ]);
        } else {
            $wajah = $this->faceRepo->create([
                'peserta_id' => $pesertaId,
                'foto_wajah_depan' => $path,
                'face_embedding' => $embedding,
                'embedding_model' => $response->json('model'),
            ]);
        }

        return [
            'id' => $wajah->wajah_id,
            'embedding_size' => count($embedding),
            'foto_wajah' => $path,
            'is_primary' => true,
            'created_at' => $wajah->created_at,
        ];
    }

    public function recognizeFace($file): ?array
    {
        $response = Http::attach(
            'image', file_get_contents($file->getRealPath()), 'face.jpg'
        )->post($this->faceServiceUrl.'/extract');

        if (! $response->successful()) {
            throw new \Exception('Face extraction failed: '.$response->body());
        }

        $inputEmbedding = $response->json('embedding');

        if (! $inputEmbedding) {
            return null;
        }

        $allFaces = $this->faceRepo->getAllActiveEmbeddings();

        if ($allFaces->isEmpty()) {
            return null;
        }

        $bestMatch = null;
        $bestDistance = PHP_FLOAT_MAX;

        foreach ($allFaces as $face) {
            $emb = $face->face_embedding;
            if (is_string($emb)) {
                $emb = json_decode($emb, true);
            }
            $distance = $this->calculateDistance($inputEmbedding, (array) $emb);

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestMatch = $face;
            }
        }

        if ($bestMatch && $bestDistance <= $this->threshold) {
            return [
                'peserta_id' => $bestMatch->peserta_id,
                'peserta' => $bestMatch->peserta,
                'distance' => $bestDistance,
                'threshold' => $this->threshold,
                'face_id' => $bestMatch->wajah_id,
            ];
        }

        return null;
    }

    private function calculateDistance(array $embedding1, array $embedding2): float
    {
        $dot = 0;
        $norm1 = 0;
        $norm2 = 0;

        foreach ($embedding1 as $i => $val) {
            $dot += $val * ($embedding2[$i] ?? 0);
            $norm1 += $val * $val;
            $norm2 += ($embedding2[$i] ?? 0) * ($embedding2[$i] ?? 0);
        }

        if ($norm1 == 0 || $norm2 == 0) {
            return 1.0;
        }

        $cosineSimilarity = $dot / (sqrt($norm1) * sqrt($norm2));

        return 1 - $cosineSimilarity;
    }

    public function registerTamuFace(string $tamuId, $file, bool $isPrimary = false): ?array
    {
        return $this->registerTamuFaces($tamuId, ['foto_wajah_depan' => $file], $isPrimary);
    }

    public function registerTamuFaces(string $tamuId, array $files, bool $isPrimary = true): ?array
    {
        $tamu = $this->tamuRepo ? $this->tamuRepo->findById($tamuId) : null;
        if (! $tamu) {
            return null;
        }

        $norm = [];
        foreach (['foto_wajah_depan' => ['foto_wajah_depan', 'depan', 'foto_depan', 'foto'], 'foto_wajah_kiri' => ['foto_wajah_kiri', 'kiri', 'foto_kiri'], 'foto_wajah_kanan' => ['foto_wajah_kanan', 'kanan', 'foto_kanan']] as $canon => $aliases) {
            foreach ($aliases as $key) {
                if (isset($files[$key]) && $files[$key] instanceof UploadedFile) {
                    $norm[$canon] = $files[$key];
                    break;
                }
            }
        }
        $depan = $norm['foto_wajah_depan'] ?? null;
        if (! $depan) {
            throw new \Exception('Foto depan wajib diisi', 422);
        }

        $paths = [];
        foreach (['foto_wajah_depan' => 'depan', 'foto_wajah_kiri' => 'kiri', 'foto_wajah_kanan' => 'kanan'] as $canon => $sudut) {
            if (! isset($norm[$canon])) {
                continue;
            }
            $ext = $norm[$canon]->getClientOriginalExtension() ?: 'jpg';
            $paths[$canon] = Storage::disk('public')->putFileAs('', $norm[$canon], 'tamu_faces/'.$tamuId.'_'.$sudut.'_'.Str::random(10).'.'.$ext);
        }

        $response = Http::attach(
            'image', file_get_contents($depan->getRealPath()), 'face.jpg'
        )->post($this->faceServiceUrl.'/extract');

        if (! $response->successful()) {
            foreach ($paths as $p) {
                Storage::disk('public')->delete($p);
            }
            throw new \Exception('Face extraction failed: '.$response->body());
        }

        $embedding = $response->json('embedding');
        if (! $embedding || count($embedding) < 128) {
            foreach ($paths as $p) {
                Storage::disk('public')->delete($p);
            }
            throw new \Exception('Invalid face embedding extracted');
        }

        $existing = TamuFaceData::where('tamu_id', $tamuId)->orderBy('is_primary', 'desc')->first();
        if ($existing) {
            foreach ($paths as $canon => $p) {
                $old = $canon === 'foto_wajah_depan' ? $existing->foto_wajah : $existing->{$canon};
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
            }
            $existing->update(array_merge(
                ['foto_wajah' => $paths['foto_wajah_depan'] ?? $existing->foto_wajah],
                array_filter(['foto_wajah_kiri' => $paths['foto_wajah_kiri'] ?? null, 'foto_wajah_kanan' => $paths['foto_wajah_kanan'] ?? null]),
                ['embedding' => $embedding, 'is_primary' => $isPrimary]
            ));
            $faceData = $existing->fresh();
        } else {
            $faceData = $this->tamuFaceRepo->create([
                'tamu_id' => $tamuId,
                'embedding' => $embedding,
                'foto_wajah' => $paths['foto_wajah_depan'],
                'foto_wajah_kiri' => $paths['foto_wajah_kiri'] ?? null,
                'foto_wajah_kanan' => $paths['foto_wajah_kanan'] ?? null,
                'is_primary' => $isPrimary,
            ]);
        }

        if ($isPrimary) {
            $this->tamuFaceRepo->setPrimaryFace($tamuId, $faceData->id);
            $faceData->is_primary = true;
        }

        $this->tamuRepo->update($tamuId, array_filter([
            'foto' => $paths['foto_wajah_depan'] ?? null,
            'foto_wajah_kiri' => $paths['foto_wajah_kiri'] ?? null,
            'foto_wajah_kanan' => $paths['foto_wajah_kanan'] ?? null,
        ]));

        return [
            'id' => $faceData->id,
            'embedding_size' => count($embedding),
            'foto_wajah' => $faceData->foto_wajah,
            'foto_wajah_kiri' => $faceData->foto_wajah_kiri,
            'foto_wajah_kanan' => $faceData->foto_wajah_kanan,
            'is_primary' => (bool) $faceData->is_primary,
            'created_at' => $faceData->created_at,
        ];
    }

    public function getFacesByPeserta(int|string $pesertaId)
    {
        $rows = $this->faceRepo->findByPesertaId($pesertaId);

        return $rows->map(function ($w) {
            return [
                'id' => $w->wajah_id,
                'foto_wajah' => $w->foto_wajah_depan,
                'is_primary' => true,
                'created_at' => $w->created_at,
            ];
        })->values();
    }

    public function getFacesByTamu(string $tamuId)
    {
        return $this->tamuFaceRepo ? $this->tamuFaceRepo->findByTamuId($tamuId) : collect();
    }

    public function deleteFace(int|string $faceId): bool
    {
        $face = $this->faceRepo->findById($faceId);
        if (! $face) {
            return false;
        }
        if ($face->foto_wajah_depan) {
            Storage::disk('public')->delete($face->foto_wajah_depan);
        }

        return $this->faceRepo->delete($faceId);
    }

    public function setPrimaryFace(int|string $pesertaId, int|string $faceId): bool
    {
        return $this->faceRepo->setPrimaryFace($pesertaId, $faceId);
    }
}
