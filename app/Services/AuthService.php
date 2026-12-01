<?php

namespace App\Services;

use App\Models\LoginLog;
use App\Models\User;
use App\Repositories\PesertaRepository;
use App\Repositories\UserRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthService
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

    protected function log(?string $userId, string $username, bool $ok, ?string $note = null): void
    {
        try {
            LoginLog::create([
                'user_id' => $userId,
                'username_attempted' => $username,
                'waktu_login' => Carbon::now(),
                'ip_address' => request()->ip(),
                'status_login' => $ok ? 'berhasil' : 'gagal',
                'keterangan' => $note,
                'created_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
        }
    }

    public function login(array $credentials): ?array
    {
        $user = $this->userRepo->findByUsername($credentials['username']);

        if (! $user) {
            $this->log(null, $credentials['username'], false, 'username tidak ditemukan');

            return null;
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            $this->log($user->id, $credentials['username'], false, 'password salah');

            return null;
        }

        if (! $user->is_active) {
            $this->log($user->id, $credentials['username'], false, 'akun dinonaktifkan');
            throw new \Exception('User account is deactivated');
        }

        if ($user->pegawai_id && (! $user->pegawai || $user->pegawai->statusPegawai?->nama_status === 'Nonaktif')) {
            $this->log($user->id, $credentials['username'], false, 'pegawai tidak aktif');
            throw new \Exception('Pegawai account is deactivated');
        }

        try {
            $token = JWTAuth::fromUser($user);
        } catch (JWTException $e) {
            throw new \Exception('Could not create token');
        }

        $peserta = null;
        if ($user->role === User::ROLE_PESERTA) {
            $peserta = $this->pesertaRepo->findByUserId($user->id);
        }

        $this->log($user->id, $credentials['username'], true);
        try {
            $user->update(['last_login_at' => Carbon::now()]);
        } catch (\Throwable $e) {
        }

        $user->refresh();

        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'nama_lengkap' => $user->nama_lengkap,
                'email' => $user->email,
                'foto' => $user->foto,
                'no_telp' => $user->no_telp,
                'alamat' => $user->alamat,
                'role' => $user->role,
                'last_login_at' => $user->last_login_at,
                'peserta_id' => $peserta ? $peserta->peserta_id : null,
                'peserta_data' => $peserta,
            ],
        ];
    }

    public function logout(): bool
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());

            return true;
        } catch (JWTException $e) {
            return false;
        }
    }

    public function refresh(): ?string
    {
        try {
            return JWTAuth::refresh(JWTAuth::getToken());
        } catch (JWTException $e) {
            return null;
        }
    }

    public function getAuthenticatedUser(): ?User
    {
        try {
            return JWTAuth::parseToken()->authenticate();
        } catch (JWTException $e) {
            return null;
        }
    }
}
