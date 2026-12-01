<?php

namespace App\Services;

use App\Models\IdentitasHikvision;
use App\Models\Pegawai;
use App\Models\PesertaMagang;
use App\Models\Tamu;
use App\Repositories\FaceRepository;
use App\Repositories\TamuFaceRepository;
use App\Support\IdentityId;
use Illuminate\Support\Facades\Http;

class IdentityService
{
    protected $faceRepo;

    protected $tamuFaceRepo;

    protected $faceServiceUrl;

    protected $threshold;

    public function __construct(FaceRepository $faceRepo, TamuFaceRepository $tamuFaceRepo)
    {
        $this->faceRepo = $faceRepo;
        $this->tamuFaceRepo = $tamuFaceRepo;
        $this->faceServiceUrl = config('face.service_url', 'http://127.0.0.1:5001');
        $this->threshold = (float) config('face.threshold', 0.6);
    }

    public function prefixOf(?string $employeeNo): ?string
    {
        return IdentityId::prefixOf($employeeNo);
    }

    public function resolveByEmployeeNo(?string $employeeNo): array
    {
        $no = strtoupper(trim((string) $employeeNo));
        if ($no === '') {
            return ['type' => 'unknown', 'id' => null, 'data' => null];
        }

        $prefix = $this->prefixOf($no);
        if ($prefix === 'TM') {
            $tamu = Tamu::where('employee_no', $no)->first();
            if ($tamu) {
                return ['type' => 'tamu', 'id' => $tamu->id, 'data' => $tamu];
            }

            return ['type' => 'unknown', 'id' => null, 'data' => null];
        }
        if ($prefix === 'PG') {
            $pegawai = Pegawai::where('employee_no', $no)->first();
            if ($pegawai) {
                return ['type' => 'pegawai', 'id' => $pegawai->pegawai_id, 'data' => $pegawai];
            }

            return ['type' => 'unknown', 'id' => null, 'data' => null];
        }

        $peserta = PesertaMagang::where('employee_no', $no)->with(['user'])->first();
        if ($peserta) {
            return ['type' => 'peserta', 'id' => $peserta->peserta_id, 'data' => $peserta];
        }

        $ident = IdentitasHikvision::where('employee_no', $no)
            ->where('jenis_identitas', 'peserta')
            ->with('peserta')->first();
        if ($ident && $ident->peserta) {
            return ['type' => 'peserta', 'id' => $ident->peserta->peserta_id, 'data' => $ident->peserta];
        }

        $tamu = Tamu::where('employee_no', $no)->first();
        if ($tamu) {
            return ['type' => 'tamu', 'id' => $tamu->id, 'data' => $tamu];
        }

        if ($prefix === null) {
            $peserta = PesertaMagang::where('employee_no', 'MG'.$no)->with(['user'])->first();
            if ($peserta) {
                return ['type' => 'peserta', 'id' => $peserta->peserta_id, 'data' => $peserta];
            }

            $tamu = Tamu::where('employee_no', 'TM'.$no)->first();
            if ($tamu) {
                return ['type' => 'tamu', 'id' => $tamu->id, 'data' => $tamu];
            }

            $pegawai = Pegawai::where('employee_no', 'PG'.$no)->first();
            if ($pegawai) {
                return ['type' => 'pegawai', 'id' => $pegawai->pegawai_id, 'data' => $pegawai];
            }
        }

        return ['type' => 'unknown', 'id' => null, 'data' => null];
    }

    public function identifyByFace($file): array
    {
        $response = Http::attach(
            'image', file_get_contents($file->getRealPath()), 'face.jpg'
        )->post($this->faceServiceUrl.'/extract');

        if (! $response->successful()) {
            throw new \Exception('Face extraction failed: '.$response->body());
        }

        $input = $response->json('embedding');
        if (! $input) {
            return ['type' => 'unknown', 'id' => null, 'data' => null, 'distance' => null];
        }

        $best = ['type' => 'unknown', 'id' => null, 'data' => null, 'distance' => PHP_FLOAT_MAX];

        foreach ($this->faceRepo->getAllActiveEmbeddings() as $face) {
            $emb = $face->face_embedding;
            if (is_string($emb)) {
                $emb = json_decode($emb, true);
            }
            $dist = $this->distance($input, (array) $emb);
            if ($dist < $best['distance']) {
                $best = ['type' => 'peserta', 'id' => $face->peserta_id, 'data' => $face->peserta, 'distance' => $dist];
            }
        }

        foreach ($this->tamuFaceRepo->getAllEmbeddings() as $face) {
            $dist = $this->distance($input, $face->embedding);
            if ($dist < $best['distance']) {
                $best = ['type' => 'tamu', 'id' => $face->tamu_id, 'data' => $face->tamu, 'distance' => $dist];
            }
        }

        if ($best['distance'] <= $this->threshold) {
            $best['threshold'] = $this->threshold;

            return $best;
        }

        return ['type' => 'unknown', 'id' => null, 'data' => null, 'distance' => $best['distance'] === PHP_FLOAT_MAX ? null : $best['distance']];
    }

    private function distance(array $a, array $b): float
    {
        $dot = 0;
        $n1 = 0;
        $n2 = 0;
        foreach ($a as $i => $val) {
            $dot += $val * ($b[$i] ?? 0);
            $n1 += $val * $val;
            $n2 += ($b[$i] ?? 0) * ($b[$i] ?? 0);
        }
        if ($n1 == 0 || $n2 == 0) {
            return 1.0;
        }

        return 1 - $dot / (sqrt($n1) * sqrt($n2));
    }
}
