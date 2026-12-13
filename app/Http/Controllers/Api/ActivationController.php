<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserAccountNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ActivationController extends Controller
{
    public function show(Request $request)
    {
        $token = $request->query('token');

        if (! $token) {
            return view('auth.activation-invalid', [
                'message' => 'Token aktivasi tidak ditemukan.',
            ]);
        }

        $user = User::where('activation_token', $token)->first();

        if (! $user || ! $user->hasValidActivationToken()) {
            return view('auth.activation-invalid', [
                'message' => 'Token aktivasi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        return view('auth.activate', [
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function activate(Request $request)
    {
        try {
            $validated = $request->validate([
                'token' => 'required|string',
                'password' => 'required|string|min:8|confirmed',
            ]);
        } catch (ValidationException $e) {
            throw $e;
        }

        try {
            $activatedUser = null;

            DB::transaction(function () use ($validated, &$activatedUser) {
                // Lock record untuk mencegah penggunaan token secara bersamaan.
                $user = User::where('activation_token', $validated['token'])
                    ->lockForUpdate()
                    ->first();

                if (! $user || ! $user->hasValidActivationToken()) {
                    throw new class('Token aktivasi tidak valid atau sudah kedaluwarsa.') extends \Exception
                    {
                        public int $status = 422;

                        public string $errorCode = 'INVALID_TOKEN';
                    };
                }

                // Simpan password baru dengan hashing.
                $user->update(['password' => Hash::make($validated['password'])]);

                // Aktifkan akun dan hapus token (satu kali pakai).
                if (! $user->activate($validated['token'])) {
                    throw new class('Gagal mengaktifkan akun. Token tidak valid.') extends \Exception
                    {
                        public int $status = 422;

                        public string $errorCode = 'ACTIVATION_FAILED';
                    };
                }

                $activatedUser = $user;
            });

            // Notifikasi dikirim setelah transaksi commit; kegagalan kirim tidak membatalkan aktivasi.
            if ($activatedUser) {
                // Simpan konteks role terverifikasi ke session server (hanya role,
                // tanpa password/token) agar tombol kembali mengarah ke login yang benar.
                $request->session()->put('post_activation_role', $activatedUser->role);

                try {
                    app(UserAccountNotificationService::class)->sendPasswordChanged($activatedUser);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil diaktifkan dan password berhasil dibuat.',
                'data' => [
                    'redirect_url' => '/aktivasi-berhasil',
                ],
            ]);
        } catch (\Exception $e) {
            $status = isset($e->status) ? (int) $e->status : 500;

            if ($status >= 500) {
                report($e);
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => $e->errorCode ?? 'ACTIVATION_FAILED',
                    'message' => $status >= 500 ? 'Gagal mengaktifkan akun. Coba lagi.' : $e->getMessage(),
                ],
            ], $status);
        }
    }

    public function success()
    {
        return view('auth.activation-success');
    }

    public function invalid()
    {
        return view('auth.activation-invalid', [
            'message' => 'Token aktivasi tidak valid atau sudah kedaluwarsa.',
        ]);
    }

    public function resend(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return response()->json([
                'success' => true,
                'message' => 'Jika email terdaftar, link aktivasi telah dikirim.',
            ]);
        }

        if ($user->is_activated) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ALREADY_ACTIVATED',
                    'message' => 'Akun sudah diaktifkan. Silakan login.',
                ],
            ], 422);
        }

        // Hasilkan token baru hanya jika belum ada token yang masih valid.
        if (! $user->hasValidActivationToken()) {
            $user->generateNewActivationToken();
        }

        app(UserAccountNotificationService::class)->sendCreated($user, '', true, false);

        return response()->json([
            'success' => true,
            'message' => 'Link aktivasi baru telah dikirim ke email Anda.',
        ]);
    }
}
