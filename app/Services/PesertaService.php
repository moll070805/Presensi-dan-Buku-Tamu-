<?php

namespace App\Services;

use App\Models\Agama;
use App\Models\CameraAbsensi;
use App\Models\CaptureWajahAbsensi;
use App\Models\IdentitasHikvision;
use App\Models\PesertaMagang;
use App\Models\User;
use App\Models\WajahPeserta;
use App\Repositories\PesertaRepository;
use App\Repositories\UserRepository;
use App\Support\IdentityId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PesertaService
{
    protected $userRepo;

    protected $pesertaRepo;

    public function __construct(
        UserRepository $userRepo,
        PesertaRepository $pesertaRepo
    ) {
        $this->userRepo = $userRepo;
        $this->pesertaRepo = $pesertaRepo;
    }

    protected function mapInput(array $data): array
    {
        $jk = strtoupper(trim((string) ($data['jenis_kelamin'] ?? 'L')));
        if (str_contains($jk, 'PEREMPUAN') || $jk === 'P') {
            $jk = 'P';
        } else {
            $jk = 'L';
        }
        $agamaId = $data['agama_id'] ?? null;
        if ($agamaId === '' || $agamaId === 0 || $agamaId === '0') {
            $agamaId = null;
        }
        if ($agamaId === null && ! empty($data['agama'])) {
            $agamaId = $this->agamaIdOf($data['agama']);
        }

        return [
            'nama' => $data['nama_lengkap'] ?? $data['nama'] ?? null,
            'nim' => $data['nim'] ?? null,
            'employee_no' => IdentityId::forPeserta($data['nim'] ?? null, $data['employee_no'] ?? null),
            'nik' => $data['nik'] ?? null,
            'tempat_lahir' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'nama_lembaga' => $data['universitas'] ?? $data['nama_lembaga'] ?? null,
            'program_studi' => $data['jurusan'] ?? $data['program_studi'] ?? null,
            'bidang_magang' => $data['bidang'] ?? $data['divisi'] ?? $data['bidang_magang'] ?? null,
            'periode_mulai' => $data['tanggal_mulai'] ?? $data['periode_mulai'] ?? null,
            'periode_selesai' => $data['tanggal_selesai'] ?? $data['periode_selesai'] ?? null,
            'jenis_kelamin' => $jk,
            'agama_id' => $agamaId,
            'pembimbing_user_id' => $data['pembimbing_user_id'] ?? null,
            'pembimbing_lembaga' => $data['pembimbing_lembaga'] ?? null,
        ];
    }

    public function agamaIdOf(?string $name): ?int
    {
        if (! $name) {
            return null;
        }
        $upper = strtoupper(trim($name));
        if (is_numeric($upper)) {
            return Agama::where('agama_id', (int) $upper)->exists() ? (int) $upper : null;
        }
        $map = [
            'ISLAM' => 'Islam', 'KRISTEN' => 'Kristen', 'KATOLIK' => 'Katolik',
            'HINDU' => 'Hindu', 'BUDDHA' => 'Buddha', 'BUDHA' => 'Buddha',
            'KONGHUCU' => 'Konghucu', 'KHONGHUCU' => 'Konghucu',
        ];
        $nama = $map[$upper] ?? $name;

        return Agama::where('nama_agama', $nama)->value('agama_id');
    }

    protected function webcamCameraId(): ?int
    {
        try {
            return CameraAbsensi::where('jenis_camera', 'webcam')->where('status', 'aktif')->value('camera_id')
                ?? CameraAbsensi::where('status', 'aktif')->value('camera_id');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function storeFaceFiles(int|string $pesertaId, array $files): array
    {
        $paths = [];
        foreach (['depan' => 'foto_wajah_depan', 'kiri' => 'foto_wajah_kiri', 'kanan' => 'foto_wajah_kanan'] as $sudut => $key) {
            $file = $files[$sudut] ?? $files[$key] ?? null;
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $paths[$key] = Storage::disk('public')->putFileAs('', $file, 'faces/'.$pesertaId.'_'.$sudut.'_'.Str::random(10).'.'.$ext);
        }

        return $paths;
    }

    protected function extractEmbedding($file): ?array
    {
        try {
            $url = rtrim((string) config('face.service_url', 'http://127.0.0.1:5001'), '/').'/extract';
            $response = Http::timeout(25)->attach('image', file_get_contents($file->getRealPath()), 'face.jpg')->post($url);
            if (! $response->successful()) {
                return null;
            }
            $emb = $response->json('embedding');
            if (! $emb || count($emb) < 128) {
                return null;
            }

            return ['embedding' => $emb, 'model' => $response->json('model')];
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function saveFacesAndCaptures(int|string $pesertaId, array $files, $ktpFile = null): array
    {
        $paths = $this->storeFaceFiles($pesertaId, $files);
        $result = ['paths' => $paths, 'wajah' => null, 'captures' => 0, 'warning' => null];
        if (! $paths) {
            return $result;
        }
        $depanFile = $files['depan'] ?? $files['foto_wajah_depan'] ?? null;
        $extracted = $depanFile instanceof UploadedFile ? $this->extractEmbedding($depanFile) : null;
        $wajah = WajahPeserta::updateOrCreate(
            ['peserta_id' => $pesertaId],
            array_merge($paths, [
                'face_embedding' => $extracted ? $extracted['embedding'] : null,
                'embedding_model' => $extracted ? $extracted['model'] : null,
            ])
        );
        $result['wajah'] = $wajah;
        if (! $extracted) {
            $result['warning'] = 'Foto wajah tersimpan, embedding menyusul (face-service tidak menjawab / wajah tak terdeteksi).';
        }
        $cameraId = $this->webcamCameraId();
        $jenisMap = ['foto_wajah_depan' => CaptureWajahAbsensi::JENIS_DEPAN, 'foto_wajah_kiri' => CaptureWajahAbsensi::JENIS_KIRI, 'foto_wajah_kanan' => CaptureWajahAbsensi::JENIS_KANAN];
        foreach ($paths as $key => $path) {
            CaptureWajahAbsensi::create([
                'peserta_id' => $pesertaId,
                'camera_id' => $cameraId,
                'jenis_capture' => $jenisMap[$key] ?? CaptureWajahAbsensi::JENIS_DEPAN,
                'file_path' => $path,
                'captured_at' => now(),
            ]);
            $result['captures']++;
        }
        $peserta = PesertaMagang::where('peserta_id', $pesertaId)->first();
        if ($peserta) {
            $this->pesertaRepo->update($pesertaId, ['foto_profil' => $paths['foto_wajah_depan'] ?? $peserta->foto_profil]);
            IdentitasHikvision::firstOrCreate(
                ['employee_no' => strtoupper((string) $peserta->employee_no), 'jenis_identitas' => 'peserta'],
                ['camera_id' => $cameraId ?? 1, 'peserta_id' => $pesertaId, 'status_sync' => 'menunggu']
            );
        }

        return $result;
    }

    public function saveWajahFiles(int|string $pesertaId, array $files): array
    {
        $saved = $this->saveFacesAndCaptures($pesertaId, $files);
        $peserta = $this->pesertaRepo->findById($pesertaId);
        if ($peserta && isset($saved['paths']['foto_wajah_depan'])) {
            $this->pesertaRepo->update($pesertaId, ['foto_profil' => $saved['paths']['foto_wajah_depan']]);
        }
        if ($peserta && $peserta->verified && ! empty($saved['paths'])) {
            $saved['enroll'] = $this->enrollToTerminal($pesertaId);
        }

        return $saved;
    }

    protected function pullFaceFiles(array &$data): array
    {
        $files = [];
        foreach (['foto_wajah_depan' => ['foto_wajah_depan', 'depan', 'foto_depan'], 'foto_wajah_kiri' => ['foto_wajah_kiri', 'kiri', 'foto_kiri'], 'foto_wajah_kanan' => ['foto_wajah_kanan', 'kanan', 'foto_kanan']] as $canon => $aliases) {
            foreach ($aliases as $key) {
                if (isset($data[$key]) && $data[$key] instanceof UploadedFile) {
                    $files[$canon] = $data[$key];
                    break;
                }
            }
        }
        unset($data['foto_wajah_depan'], $data['foto_wajah_kiri'], $data['foto_wajah_kanan'], $data['depan'], $data['kiri'], $data['kanan'], $data['foto_depan'], $data['foto_kiri'], $data['foto_kanan'], $data['foto']);

        return $files;
    }

    public function register(array $data, $fotoFile = null, $ktpFile = null): PesertaMagang
    {
        $faceFiles = $this->pullFaceFiles($data);
        if ($fotoFile instanceof UploadedFile && ! isset($faceFiles['foto_wajah_depan'])) {
            $faceFiles['foto_wajah_depan'] = $fotoFile;
        }
        unset($data['foto'], $data['foto_ktp']);
        if (! $ktpFile && isset($data['ktp_file']) && $data['ktp_file'] instanceof UploadedFile) {
            $ktpFile = $data['ktp_file'];
        }
        unset($data['ktp_file']);

        return DB::transaction(function () use ($data, $faceFiles, $ktpFile) {
            $user = $this->userRepo->create([
                'username' => $data['username'],
                'password' => $data['password'],
                'email' => $data['email'],
                'nama_lengkap' => $data['nama_lengkap'] ?? $data['nama'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'role' => User::ROLE_PESERTA,
                'is_active' => true,
            ]);

            $peserta = $this->pesertaRepo->create(array_merge($this->mapInput($data), [
                'user_id' => $user->id,
                'status' => PesertaMagang::STATUS_AKTIF,
                'verified' => false,
            ]));

            if ($ktpFile) {
                $path = $this->storeKtpFile($peserta->peserta_id, $ktpFile);
                $this->pesertaRepo->update($peserta->peserta_id, ['foto_ktp' => $path]);
                $peserta->foto_ktp = $path;
            }

            if ($faceFiles) {
                $saved = $this->saveFacesAndCaptures($peserta->peserta_id, $faceFiles, $ktpFile);
                $peserta->foto_profil = $saved['paths']['foto_wajah_depan'] ?? $peserta->foto_profil;
                $peserta->face_warning = $saved['warning'];
                if (! empty($saved['paths']['foto_wajah_depan'])) {
                    $this->pesertaRepo->update($peserta->peserta_id, ['verified' => true]);
                    $peserta->verified = true;
                }
            }

            return $peserta;
        });
    }

    public function enrollAfterRegister(int|string $pesertaId): ?array
    {
        $peserta = $this->pesertaRepo->findById($pesertaId);
        if (! $peserta || ! $peserta->verified || ! $peserta->wajah) {
            return null;
        }

        return $this->enrollToTerminal($pesertaId);
    }

    public function getProfile(string $userId): ?array
    {
        $peserta = $this->pesertaRepo->findByUserId($userId);

        if (! $peserta) {
            return null;
        }

        return [
            'id' => $peserta->peserta_id,
            'user_id' => $peserta->user_id,
            'nama_lengkap' => $peserta->nama,
            'nama' => $peserta->nama,
            'nim' => $peserta->nim,
            'employee_no' => $peserta->employee_no,
            'nik' => $peserta->getRawOriginal('nik'),
            'nik_masked' => $peserta->nik_masked,
            'tempat_lahir' => $peserta->tempat_lahir,
            'tanggal_lahir' => $peserta->tanggal_lahir,
            'alamat' => $peserta->alamat,
            'divisi' => $peserta->bidang_magang,
            'jurusan' => $peserta->program_studi,
            'bidang' => $peserta->bidang_magang,
            'universitas' => $peserta->nama_lembaga,
            'jenis_kelamin' => $peserta->jenis_kelamin,
            'agama_id' => $peserta->agama_id,
            'agama' => $peserta->agama?->nama_agama,
            'pembimbing_id' => $peserta->getPembimbingIdSafe(),
            'pembimbing_dinas' => $peserta->pembimbing ? ['pegawai_id' => $peserta->pembimbing->pegawai_id, 'nama' => $peserta->pembimbing->nama_lengkap, 'nip' => $peserta->pembimbing->pegawai ? $peserta->pembimbing->pegawai->nip : null] : null,
            'pembimbing_lembaga' => $peserta->pembimbing_lembaga,
            'tanggal_mulai' => $peserta->periode_mulai,
            'tanggal_selesai' => $peserta->periode_selesai,
            'foto_profil' => $peserta->foto_profil,
            'wajah' => $peserta->wajah ? ['wajah_id' => $peserta->wajah->wajah_id, 'foto_wajah_depan' => $peserta->wajah->foto_wajah_depan, 'foto_wajah_kiri' => $peserta->wajah->foto_wajah_kiri, 'foto_wajah_kanan' => $peserta->wajah->foto_wajah_kanan, 'has_embedding' => ! empty($peserta->wajah->face_embedding), 'embedding_model' => $peserta->wajah->embedding_model] : null,
            'status' => $peserta->status,
            'verified' => $peserta->verified,
            'created_at' => $peserta->created_at,
            'user' => [
                'username' => $peserta->user->username,
                'email' => $peserta->user->email,
            ],
        ];
    }

    public function updateProfile(string $userId, array $data): bool
    {
        $peserta = $this->pesertaRepo->findByUserId($userId);

        if (! $peserta) {
            return false;
        }

        $map = [
            'nama_lengkap' => 'nama', 'nama' => 'nama',
            'divisi' => 'bidang_magang', 'bidang' => 'bidang_magang', 'bidang_magang' => 'bidang_magang',
            'jurusan' => 'program_studi', 'program_studi' => 'program_studi',
            'universitas' => 'nama_lembaga', 'nama_lembaga' => 'nama_lembaga',
            'tempat_lahir' => 'tempat_lahir', 'tanggal_lahir' => 'tanggal_lahir', 'alamat' => 'alamat',
            'pembimbing_lembaga' => 'pembimbing_lembaga',
        ];
        $updateData = [];
        foreach ($map as $in => $col) {
            if (isset($data[$in])) {
                $updateData[$col] = $data[$in];
            }
        }
        if (isset($data['jenis_kelamin'])) {
            $jk = strtoupper(trim((string) $data['jenis_kelamin']));
            $updateData['jenis_kelamin'] = str_contains($jk, 'PEREMPUAN') || $jk === 'P' ? 'P' : 'L';
        }
        if (array_key_exists('agama_id', $data)) {
            $updateData['agama_id'] = $data['agama_id'] ?: null;
        } elseif (! empty($data['agama'])) {
            $updateData['agama_id'] = $this->agamaIdOf($data['agama']);
        }

        $tersimpan = $this->pesertaRepo->update($peserta->peserta_id, $updateData);
        if ($tersimpan && array_key_exists('nama', $updateData)) {
            $this->tandaiPerluSinkron($peserta->peserta_id);
        }

        return $tersimpan;
    }

    public function createByAdmin(array $data, $ktpFile = null, array $faceFiles = []): PesertaMagang
    {
        $pulled = $this->pullFaceFiles($data);
        $faceFiles = array_merge($pulled, $faceFiles);
        if ($ktpFile instanceof UploadedFile) {
            unset($data['foto_ktp'], $data['ktp_file']);
        } else {
            if (isset($data['ktp_file']) && $data['ktp_file'] instanceof UploadedFile) {
                $ktpFile = $data['ktp_file'];
            }
            unset($data['foto_ktp'], $data['ktp_file']);
        }

        return DB::transaction(function () use ($data, $ktpFile, $faceFiles) {
            $user = $this->userRepo->create([
                'username' => $data['username'],
                'password' => $data['password'],
                'email' => $data['email'],
                'nama_lengkap' => $data['nama_lengkap'] ?? $data['nama'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'role' => User::ROLE_PESERTA,
                'is_active' => true,
            ]);

            $peserta = $this->pesertaRepo->create(array_merge($this->mapInput($data), [
                'user_id' => $user->id,
                'status' => PesertaMagang::STATUS_AKTIF,
                'verified' => true,
            ]));

            if ($ktpFile) {
                $path = $this->storeKtpFile($peserta->peserta_id, $ktpFile);
                $this->pesertaRepo->update($peserta->peserta_id, ['foto_ktp' => $path]);
                $peserta->foto_ktp = $path;
            }

            if ($faceFiles) {
                $saved = $this->saveFacesAndCaptures($peserta->peserta_id, $faceFiles, $ktpFile);
                $peserta->foto_profil = $saved['paths']['foto_wajah_depan'] ?? $peserta->foto_profil;
                $peserta->face_warning = $saved['warning'];
            }

            return $peserta;
        });
    }

    public function updateByAdmin(int|string $pesertaId, array $data): bool
    {
        $peserta = $this->pesertaRepo->findById($pesertaId);
        if (! $peserta) {
            return false;
        }

        $mapped = array_filter($this->mapInput($data), fn ($v) => $v !== null);

        $userUpdate = [];
        if (! empty($data['email']) && $peserta->user && $peserta->user->email !== $data['email']) {
            $userUpdate['email'] = $data['email'];
        }
        if ($userUpdate) {
            $this->userRepo->update($peserta->user_id, $userUpdate);
        }

        $tersimpan = $this->pesertaRepo->update($pesertaId, $mapped);
        if ($tersimpan && (array_key_exists('nama', $mapped) || array_key_exists('foto_profil', $mapped))) {
            $this->tandaiPerluSinkron($pesertaId);
        }

        return $tersimpan;
    }

    protected function storeKtpFile(int|string $pesertaId, $file): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'ktp/'.$pesertaId.'_'.Str::random(10).'.'.$extension;

        return Storage::disk('public')->putFileAs('', $file, $filename);
    }

    public function getDetail(int|string $pesertaId, bool $withNik = false): ?array
    {
        $peserta = $this->pesertaRepo->findById($pesertaId);

        if (! $peserta) {
            return null;
        }

        $arr = $peserta->toMaskedArray();
        $arr['nama_lengkap'] = $peserta->nama;
        $arr['divisi'] = $peserta->bidang_magang;
        $arr['jurusan'] = $peserta->program_studi;
        $arr['bidang'] = $peserta->bidang_magang;
        $arr['universitas'] = $peserta->nama_lembaga;
        $arr['jenis_kelamin'] = $peserta->jenis_kelamin;
        $arr['agama_id'] = $peserta->agama_id;
        $arr['agama'] = $peserta->agama?->nama_agama;
        $arr['pembimbing_id'] = $peserta->getPembimbingIdSafe();
        $arr['feature_disabled'] = ! PesertaMagang::hasPembimbingCol();
        $arr['pembimbing_dinas'] = $peserta->pembimbing ? ['pegawai_id' => $peserta->pembimbing->pegawai_id, 'nama' => $peserta->pembimbing->nama_lengkap, 'nip' => $peserta->pembimbing->pegawai ? $peserta->pembimbing->pegawai->nip : null] : null;
        $arr['pembimbing_lembaga'] = $peserta->pembimbing_lembaga;
        $arr['tanggal_mulai'] = $peserta->periode_mulai;
        $arr['tanggal_selesai'] = $peserta->periode_selesai;
        $arr['wajah'] = $peserta->wajah ? ['wajah_id' => $peserta->wajah->wajah_id, 'foto_wajah_depan' => $peserta->wajah->foto_wajah_depan, 'foto_wajah_kiri' => $peserta->wajah->foto_wajah_kiri, 'foto_wajah_kanan' => $peserta->wajah->foto_wajah_kanan, 'has_embedding' => ! empty($peserta->wajah->face_embedding)] : null;
        $arr['identitas'] = $peserta->identitas ? ['status_sync' => $peserta->identitas->status_sync, 'synced_at' => $peserta->identitas->synced_at, 'employee_no' => $peserta->identitas->employee_no] : null;
        $arr['captures'] = $peserta->captures ? $peserta->captures->map(fn ($c) => ['capture_id' => $c->capture_id, 'jenis_capture' => $c->jenis_capture, 'file_path' => $c->file_path, 'captured_at' => $c->captured_at])->values()->all() : [];
        if ($withNik) {
            $arr['nik'] = $peserta->getRawOriginal('nik');
        }

        return $arr;
    }

    /**
     * Beri tahu admin bahwa nama/wajah yang kini tersimpan di terminal sudah tertinggal
     * dari database. 'menunggu' dipakai ulang karena kolom status_sync sebuah enum
     * ('menunggu','berhasil','gagal') sehingga tidak perlu migrasi.
     */
    protected function tandaiPerluSinkron(int|string $pesertaId): void
    {
        try {
            $ident = IdentitasHikvision::where('peserta_id', $pesertaId)
                ->where('jenis_identitas', 'peserta')->first();
            if ($ident && $ident->status_sync !== 'menunggu') {
                $ident->status_sync = 'menunggu';
                $ident->save();
            }
        } catch (\Throwable $e) {
        }
    }

    public function enrollToTerminal(int|string $pesertaId): array
    {
        try {
            $res = app(HikEnrollService::class)->enrollPeserta($pesertaId);
        } catch (\Throwable $e) {
            $res = ['ok' => false, 'error' => $e->getMessage()];
        }
        $body = $res['body'] ?? [];
        $ok = (bool) ($res['ok'] ?? false);
        $errRaw = $body['error'] ?? ($res['error'] ?? null);
        $terminalMsg = $body['message'] ?? $body['data']['response']['errorMsg'] ?? (is_array($errRaw) ? ($errRaw['message'] ?? null) : $errRaw) ?: 'terminal tak terjangkau, kirim ulang nanti';
        if (! is_string($terminalMsg)) {
            $terminalMsg = 'terminal tak terjangkau, kirim ulang nanti';
        } elseif (preg_match('/timed out|curl error 28|connection (refused|timed out)|could not resolve|failed to connect/i', $terminalMsg)) {
            $terminalMsg = 'terminal tak terjangkau (timeout), kirim ulang via tombol Terminal';
        } else {
            $terminalMsg = mb_substr($terminalMsg, 0, 150);
        }
        $already = (bool) ($body['data']['already_exists'] ?? $body['data']['alreadyExists'] ?? false);
        try {
            $ident = IdentitasHikvision::where('peserta_id', $pesertaId)->where('jenis_identitas', 'peserta')->first();
            if ($ident) {
                $ident->status_sync = $ok ? 'berhasil' : 'gagal';
                $ident->synced_at = $ok ? now() : $ident->synced_at;
                $ident->save();
            }
        } catch (\Throwable $e) {
        }
        $this->lastEnroll = ['ok' => $ok, 'already_exists' => $already, 'message' => $terminalMsg, 'body' => $body];

        return $this->lastEnroll;
    }

    public function verifyPeserta(int|string $pesertaId): bool
    {
        $peserta = $this->pesertaRepo->findById($pesertaId);

        if (! $peserta) {
            return false;
        }

        $ok = $this->pesertaRepo->update($pesertaId, ['verified' => true]);
        $this->lastEnroll = null;
        if ($ok) {
            $fresh = $this->pesertaRepo->findById($pesertaId);
            if ($fresh && $fresh->wajah) {
                $this->enrollToTerminal($pesertaId);
            } else {
                $this->lastEnroll = ['ok' => false, 'skipped' => true, 'message' => 'Belum ada foto wajah, enroll dilewati'];
            }
        }

        return $ok;
    }

    protected $lastEnroll = null;

    public function lastEnrollResult(): ?array
    {
        return $this->lastEnroll;
    }

    public function uploadFotoProfile(int|string $pesertaId, $file): ?string
    {
        $peserta = $this->pesertaRepo->findById($pesertaId);

        if (! $peserta) {
            return null;
        }

        if ($peserta->foto_profil) {
            Storage::disk('public')->delete($peserta->foto_profil);
        }

        $extension = $file->getClientOriginalExtension();
        $filename = 'profile/'.$pesertaId.'_'.Str::random(10).'.'.$extension;
        $path = Storage::disk('public')->putFileAs('', $file, $filename);

        $this->pesertaRepo->update($pesertaId, ['foto_profil' => $path]);
        WajahPeserta::updateOrCreate(
            ['peserta_id' => $pesertaId],
            ['foto_wajah_depan' => $path]
        );
        $this->tandaiPerluSinkron($pesertaId);

        return $path;
    }

    public function listPeserta(int $limit = 10, int $page = 1, array $filters = [])
    {
        return $this->pesertaRepo->paginate($limit, $page, $filters);
    }

    public function getPesertaById(int|string $pesertaId): ?PesertaMagang
    {
        return $this->pesertaRepo->findById($pesertaId);
    }

    public function getPesertaByUserId(string $userId): ?PesertaMagang
    {
        return $this->pesertaRepo->findByUserId($userId);
    }

    public function updateStatus(int|string $pesertaId, string $status): bool
    {
        $allowed = [PesertaMagang::STATUS_AKTIF, PesertaMagang::STATUS_SELESAI, 'ditolak'];
        if (! in_array($status, $allowed)) {
            return false;
        }
        $dbStatus = $status === 'ditolak' ? PesertaMagang::STATUS_NONAKTIF : $status;

        return $this->pesertaRepo->update($pesertaId, ['status' => $dbStatus]);
    }

    public function assignPembimbing(int|string $pesertaId, ?string $pembimbingUserId): bool
    {
        if (! PesertaMagang::hasPembimbingCol()) {
            throw new \Exception('FEATURE_DISABLED');
        }

        $peserta = $this->pesertaRepo->findById($pesertaId);

        if (! $peserta) {
            return false;
        }

        if ($pembimbingUserId) {
            $pembimbing = $this->userRepo->findById($pembimbingUserId);

            if (! $pembimbing) {
                throw new \Exception('User pembimbing tidak valid');
            }

            if ($pembimbing->role !== User::ROLE_PEMBIMBING && ! $pembimbing->pegawai) {
                throw new \Exception('User pembimbing tidak valid');
            }
        }

        return $this->pesertaRepo->update($pesertaId, ['pembimbing_user_id' => $pembimbingUserId]);
    }

    public function deletePeserta(int|string $pesertaId): bool
    {
        return $this->pesertaRepo->delete($pesertaId);
    }
}
