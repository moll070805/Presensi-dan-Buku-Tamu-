<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterPesertaRequest;
use App\Models\WajahPeserta;
use App\Services\AuthService;
use App\Services\FaceService;
use App\Services\PesertaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    protected $authService;

    protected $pesertaService;

    protected $faceService;

    public function __construct(
        AuthService $authService,
        PesertaService $pesertaService,
        FaceService $faceService
    ) {
        $this->authService = $authService;
        $this->pesertaService = $pesertaService;
        $this->faceService = $faceService;
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_CREDENTIALS',
                        'message' => 'Username atau password salah',
                    ],
                ], 401);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Login berhasil',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'LOGIN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function register(RegisterPesertaRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            foreach (['foto_wajah_depan', 'foto_wajah_kiri', 'foto_wajah_kanan'] as $key) {
                if ($request->hasFile($key)) {
                    $data[$key] = $request->file($key);
                }
            }
            $peserta = $this->pesertaService->register(
                $data,
                $request->file('foto'),
                $request->file('foto_ktp')
            );

            $faceResult = null;
            $existing = WajahPeserta::where('peserta_id', $peserta->id)->first();
            if ($existing) {
                $faceResult = [
                    'id' => $existing->wajah_id,
                    'embedding_size' => is_array($existing->face_embedding) ? count($existing->face_embedding) : null,
                    'foto_wajah' => $existing->foto_wajah_depan,
                    'foto_wajah_kiri' => $existing->foto_wajah_kiri,
                    'foto_wajah_kanan' => $existing->foto_wajah_kanan,
                    'is_primary' => true,
                ];
                if (empty($existing->face_embedding) && $peserta->face_warning) {
                    $faceResult['warning'] = $peserta->face_warning;
                }
            } elseif ($request->hasFile('foto')) {
                try {
                    $faceResult = $this->faceService->registerFace(
                        $peserta->id,
                        $request->file('foto'),
                        true
                    );
                } catch (\Exception $e) {
                    $faceResult = ['warning' => 'Foto profil tersimpan, registrasi wajah gagal: '.$e->getMessage()];
                }
            }

            $enroll = $this->pesertaService->enrollAfterRegister($peserta->id);

            return response()->json([
                'success' => true,
                'data' => [
                    'peserta' => $peserta,
                    'face' => $faceResult,
                    'enroll' => $enroll,
                ],
                'message' => $enroll && ($enroll['ok'] ?? false)
                    ? 'Registrasi berhasil, wajah terkirim ke terminal — langsung bisa tap absensi'
                    : 'Registrasi berhasil'.($peserta->verified ? ', tapi wajah BELUM masuk terminal: '.($enroll['message'] ?? 'upload wajah dulu') : ', menunggu verifikasi admin'),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'REGISTER_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function logout(): JsonResponse
    {
        try {
            $this->authService->logout();

            return response()->json([
                'success' => true,
                'message' => 'Logout berhasil',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'LOGOUT_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function refresh(): JsonResponse
    {
        try {
            $token = $this->authService->refresh();

            if (! $token) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'REFRESH_FAILED',
                        'message' => 'Gagal refresh token',
                    ],
                ], 401);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'access_token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 60,
                ],
                'message' => 'Token berhasil di-refresh',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'REFRESH_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $this->authService->getAuthenticatedUser();
        if (! $user) {
            return response()->json(['success' => false, 'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'User tidak ditemukan']], 404);
        }
        $validated = $request->validate([
            'nama_lengkap' => 'nullable|string|max:150',
            'username' => 'sometimes|string|min:3|max:50|unique:users,username,'.$user->id.',id',
            'email' => 'nullable|email|max:100|unique:users,email,'.$user->id.',id',
            'no_telp' => 'nullable|string|max:30',
            'alamat' => 'nullable|string|max:500',
        ]);
        $user->update($validated);

        return response()->json(['success' => true, 'data' => $user->fresh(), 'message' => 'Profil diperbarui']);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $this->authService->getAuthenticatedUser();
        if (! $user) {
            return response()->json(['success' => false, 'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'User tidak ditemukan']], 404);
        }
        $validated = $request->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:6|max:100|confirmed',
        ]);
        if (! Hash::check($validated['password_lama'], $user->password)) {
            return response()->json(['success' => false, 'error' => ['code' => 'WRONG_PASSWORD', 'message' => 'Password lama salah']], 422);
        }
        $user->update(['password' => Hash::make($validated['password_baru'])]);

        return response()->json(['success' => true, 'message' => 'Password diganti']);
    }

    public function me(): JsonResponse
    {
        try {
            $user = $this->authService->getAuthenticatedUser();

            if (! $user) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'USER_NOT_FOUND',
                        'message' => 'User tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $user,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_USER_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
