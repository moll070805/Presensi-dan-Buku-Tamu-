<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TamuOperator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class TamuOperatorController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|min:3|max:50',
            'password' => 'required|string|min:6',
        ]);
        $operator = TamuOperator::where('username', $validated['username'])->first();
        if (! $operator || ! Hash::check($validated['password'], $operator->password)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'Username atau password salah'],
            ], 401);
        }
        if (! $operator->is_active) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ACCOUNT_DEACTIVATED', 'message' => 'Akun operator dinonaktifkan'],
            ], 403);
        }
        $operator->update(['last_login_at' => Carbon::now()]);

        return response()->json([
            'success' => true,
            'data' => [
                'access_token' => JWTAuth::fromUser($operator),
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
                'user' => $operator->fresh()->makeHidden('password'),
            ],
            'message' => 'Login berhasil',
        ]);
    }

    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json(['success' => true, 'message' => 'Logout berhasil']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'LOGOUT_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function me(Request $request)
    {
        return response()->json(['success' => true, 'data' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $operator = $request->user();
        $validated = $request->validate([
            'nama' => 'sometimes|string|min:3|max:100',
            'email' => 'nullable|email|max:100|unique:mysql_tamu.tamu_operators,email,'.$operator->id.',id',
        ]);
        $operator->update($validated);

        return response()->json([
            'success' => true,
            'data' => $operator->fresh()->makeHidden('password'),
            'message' => 'Profil diperbarui',
        ]);
    }

    public function updatePassword(Request $request)
    {
        $operator = $request->user();
        $validated = $request->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:6|max:100|confirmed',
        ]);
        if (! Hash::check($validated['password_lama'], $operator->password)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'WRONG_PASSWORD', 'message' => 'Password lama salah'],
            ], 422);
        }
        $operator->update(['password' => Hash::make($validated['password_baru'])]);

        return response()->json(['success' => true, 'message' => 'Password diganti']);
    }
}
