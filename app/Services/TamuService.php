<?php

namespace App\Services;

use App\Repositories\KunjunganRepository;
use App\Repositories\TamuRepository;
use App\Support\IdentityId;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TamuService
{
    protected $tamuRepo;

    protected $kunjunganRepo;

    protected $face;

    public function __construct(
        TamuRepository $tamuRepo,
        KunjunganRepository $kunjunganRepo,
        ?FaceService $face = null
    ) {
        $this->tamuRepo = $tamuRepo;
        $this->kunjunganRepo = $kunjunganRepo;
        $this->face = $face;
    }

    protected function pullFaceFiles(array &$data): array
    {
        $files = [];
        foreach (['foto_wajah_depan' => ['foto_wajah_depan', 'depan', 'foto_depan'], 'foto_wajah_kiri' => ['foto_wajah_kiri', 'kiri', 'foto_kiri'], 'foto_wajah_kanan' => ['foto_wajah_kanan', 'kanan', 'foto_kanan']] as $canon => $aliases) {
            foreach ($aliases as $key) {
                if (isset($data[$key]) && $data[$key] instanceof UploadedFile) {
                    $files[$canon] = $data[$key];
                    unset($data[$key]);
                    break;
                }
            }
        }
        if (isset($data['foto']) && $data['foto'] instanceof UploadedFile && ! isset($files['foto_wajah_depan'])) {
            $files['foto_wajah_depan'] = $data['foto'];
        }
        unset($data['foto'], $data['depan'], $data['kiri'], $data['kanan'], $data['foto_depan'], $data['foto_kiri'], $data['foto_kanan']);

        return $files;
    }

    protected function storeFaceFiles(string $tamuId, array $files): array
    {
        $paths = [];
        foreach (['foto_wajah_depan' => 'depan', 'foto_wajah_kiri' => 'kiri', 'foto_wajah_kanan' => 'kanan'] as $canon => $sudut) {
            if (! isset($files[$canon])) {
                continue;
            }
            $file = $files[$canon];
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $key = $canon === 'foto_wajah_depan' ? 'foto' : $canon;
            $paths[$key] = Storage::disk('public')->putFileAs('', $file, 'tamu/'.$tamuId.'_'.$sudut.'_'.Str::random(10).'.'.$ext);
        }

        return $paths;
    }

    public function saveWajahFiles(string $tamuId, array $files, bool $isPrimary = true): array
    {
        if (! $this->face) {
            $paths = $this->storeFaceFiles($tamuId, $files);
            if (isset($paths['foto'])) {
                $this->tamuRepo->update($tamuId, $paths);
            }

            return ['paths' => $paths, 'face' => null, 'warning' => 'Face-service injeksi tidak tersedia, foto tersimpan tanpa embedding.'];
        }

        return ['face' => $this->face->registerTamuFaces($tamuId, $files, $isPrimary), 'paths' => [], 'warning' => null];
    }

    public function createTamu(array $data, $fotoFile = null)
    {
        $faceFiles = $this->pullFaceFiles($data);
        if ($fotoFile instanceof UploadedFile && ! isset($faceFiles['foto_wajah_depan'])) {
            $faceFiles['foto_wajah_depan'] = $fotoFile;
        }

        if (empty($data['employee_no'])) {
            $data['employee_no'] = IdentityId::forTamu($data['nik'] ?? null);
        } else {
            $given = IdentityId::normalize($data['employee_no']);
            $data['employee_no'] = str_starts_with($given, IdentityId::TAMU) ? $given : IdentityId::forTamu($data['nik'] ?? null, $given);
        }

        $tamu = $this->tamuRepo->create($data);
        $faceResult = null;
        $warning = null;
        if ($faceFiles) {
            try {
                $saved = $this->saveWajahFiles($tamu->id, $faceFiles, true);
                $faceResult = $saved['face'];
                $warning = $saved['warning'];
            } catch (\Throwable $e) {
                $paths = $this->storeFaceFiles($tamu->id, $faceFiles);
                if ($paths) {
                    $this->tamuRepo->update($tamu->id, $paths);
                }
                $warning = 'Foto tersimpan, registrasi wajah gagal: '.$e->getMessage();
            }
            $tamu = $this->tamuRepo->findById($tamu->id);
        }
        $tamu->face_warning = $warning;
        $tamu->face_result = $faceResult;

        return $tamu;
    }

    public function findOrCreateTamu(array $data)
    {
        return $this->tamuRepo->findOrCreate($data);
    }

    public function getTamuById(string $tamuId)
    {
        return $this->tamuRepo->findById($tamuId);
    }

    public function updateTamu(string $tamuId, array $data, $fotoFile = null)
    {
        $faceFiles = $this->pullFaceFiles($data);
        if ($fotoFile instanceof UploadedFile && ! isset($faceFiles['foto_wajah_depan'])) {
            $faceFiles['foto_wajah_depan'] = $fotoFile;
        }

        if ($faceFiles) {
            $tamu = $this->tamuRepo->findById($tamuId);
            if (! $tamu) {
                return false;
            }
            foreach (['foto' => 'foto_wajah_depan', 'foto_wajah_kiri' => 'foto_wajah_kiri', 'foto_wajah_kanan' => 'foto_wajah_kanan'] as $col => $canon) {
                if (isset($faceFiles[$canon]) && $tamu->{$col}) {
                    Storage::disk('public')->delete($tamu->{$col});
                }
            }
            try {
                $this->saveWajahFiles($tamuId, $faceFiles, true);
            } catch (\Throwable $e) {
                return $this->tamuRepo->update($tamuId, $data);
            }
        }

        return $this->tamuRepo->update($tamuId, $data);
    }

    public function deleteTamu(string $tamuId)
    {
        $tamu = $this->tamuRepo->findById($tamuId);
        if ($tamu) {
            foreach (['foto', 'foto_wajah_kiri', 'foto_wajah_kanan'] as $col) {
                if ($tamu->{$col}) {
                    Storage::disk('public')->delete($tamu->{$col});
                }
            }
            foreach ($tamu->faceData ?? [] as $fd) {
                foreach ([$fd->foto_wajah, $fd->foto_wajah_kiri, $fd->foto_wajah_kanan] as $p) {
                    if ($p) {
                        Storage::disk('public')->delete($p);
                    }
                }
            }
        }

        return $this->tamuRepo->delete($tamuId);
    }

    public function listTamu(int $limit = 10, int $page = 1, ?string $search = null)
    {
        return $this->tamuRepo->paginate($limit, $page, $search);
    }

    public function inputKunjungan(array $data, ?string $userId = null, $fotoFile = null)
    {
        $faceFiles = $this->pullFaceFiles($data);
        if ($fotoFile instanceof UploadedFile && ! isset($faceFiles['foto_wajah_depan'])) {
            $faceFiles['foto_wajah_depan'] = $fotoFile;
        }
        $hasFaces = ! empty($faceFiles);

        // 1. Cek apakah tamu sudah ada
        if (isset($data['tamu_id']) && $data['tamu_id']) {
            $tamu = $this->tamuRepo->findById($data['tamu_id']);
            if (! $tamu) {
                throw new \Exception('Tamu tidak ditemukan', 404);
            }
            if ($hasFaces) {
                try {
                    $this->saveWajahFiles($tamu->id, $faceFiles, true);
                    $tamu = $this->tamuRepo->findById($tamu->id);
                } catch (\Throwable $e) {
                    $paths = $this->storeFaceFiles($tamu->id, $faceFiles);
                    if ($paths) {
                        $this->tamuRepo->update($tamu->id, $paths);
                        $tamu = $this->tamuRepo->findById($tamu->id);
                    }
                }
            }
        } else {
            $tamu = null;
            if (! empty($data['no_telp'])) {
                $tamu = $this->tamuRepo->findByNoTelp($data['no_telp']);
            }
            if (! $tamu && ! empty($data['email'])) {
                $tamu = $this->tamuRepo->findByEmail($data['email']);
            }
            if ($tamu) {
                if ($hasFaces && (! $tamu->foto || ! $tamu->foto_wajah_kiri || ! $tamu->foto_wajah_kanan)) {
                    try {
                        $this->saveWajahFiles($tamu->id, $faceFiles, true);
                        $tamu = $this->tamuRepo->findById($tamu->id);
                    } catch (\Throwable $e) {
                    }
                }
            } else {
                $tamuData = [
                    'nama' => $data['nama'],
                    'nik' => $data['nik'] ?? null,
                    'alamat' => $data['alamat'] ?? null,
                    'employee_no' => IdentityId::forTamu($data['nik'] ?? null, $data['employee_no'] ?? null),
                    'instansi' => $data['instansi'] ?? null,
                    'no_telp' => $data['no_telp'],
                    'email' => $data['email'] ?? null,
                ];
                $tamu = $this->tamuRepo->create($tamuData);
                if ($hasFaces) {
                    try {
                        $this->saveWajahFiles($tamu->id, $faceFiles, true);
                        $tamu = $this->tamuRepo->findById($tamu->id);
                    } catch (\Throwable $e) {
                        $paths = $this->storeFaceFiles($tamu->id, $faceFiles);
                        if ($paths) {
                            $this->tamuRepo->update($tamu->id, $paths);
                            $tamu = $this->tamuRepo->findById($tamu->id);
                        }
                    }
                }
            }
        }

        // 2. Buat kunjungan
        $kunjunganData = [
            'tamu_id' => $tamu->id,
            'user_id' => $userId,
            'tujuan' => $data['tujuan'],
            'bertemu' => $data['bertemu'] ?? null,
            'waktu_in' => Carbon::now(),
            'catatan' => $data['catatan'] ?? null,
            'kamera_asal' => $data['kamera_asal'] ?? ($hasFaces ? 'webcam' : null),
        ];

        $kunjungan = $this->kunjunganRepo->create($kunjunganData);

        $enroll = null;
        try {
            $enroll = app(HikEnrollService::class)->enrollTamu($tamu->id);
        } catch (\Throwable $e) {
            $enroll = ['ok' => false, 'error' => $e->getMessage()];
        }

        return [
            'kunjungan' => $kunjungan,
            'tamu' => $tamu,
            'enroll' => $enroll,
        ];
    }

    public function updateKeluar(string $kunjunganId, ?string $catatan = null)
    {
        $kunjungan = $this->kunjunganRepo->findById($kunjunganId);

        if (! $kunjungan) {
            throw new \Exception('Kunjungan tidak ditemukan', 404);
        }

        if ($kunjungan->waktu_out) {
            throw new \Exception('Tamu sudah keluar', 409);
        }

        $updateData = [
            'waktu_out' => Carbon::now(),
        ];

        if ($catatan) {
            $updateData['catatan'] = $catatan;
        }

        return $this->kunjunganRepo->update($kunjunganId, $updateData);
    }

    public function getKunjunganById(string $kunjunganId)
    {
        return $this->kunjunganRepo->findById($kunjunganId);
    }

    public function listKunjungan(int $limit = 10, int $page = 1, array $filters = [])
    {
        return $this->kunjunganRepo->paginate($limit, $page, $filters);
    }

    public function getRiwayatTamu(string $tamuId, int $limit = 10, int $page = 1)
    {
        return $this->kunjunganRepo->findByTamuId($tamuId, $limit, $page);
    }

    public function getActiveKunjunganToday()
    {
        return $this->kunjunganRepo->getActiveToday();
    }

    public function getLaporanKunjungan(string $startDate, string $endDate, int $limit = 10, int $page = 1)
    {
        return $this->kunjunganRepo->paginate($limit, $page, [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public function getTodayList(int $limit = 10, int $page = 1)
    {
        return $this->kunjunganRepo->todayPaginate($limit, $page);
    }

    public function getTodayStats(): array
    {
        return $this->kunjunganRepo->todayStats();
    }

    public function getDashboardStats(): array
    {
        $stats = $this->kunjunganRepo->todayStats();
        $total = (int) ($stats['total'] ?? 0);
        $active = (int) ($stats['active'] ?? 0);
        $done = max(0, $total - $active);

        return [
            'total_hari_ini' => $total,
            'selisih_kemarin' => (int) ($stats['diff_yesterday'] ?? 0),
            'sedang_berkunjung' => $active,
            'kunjungan_selesai' => $done,
            'selesai_persen' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'dengan_janji' => (int) ($stats['with_appointment'] ?? 0),
        ];
    }
}
