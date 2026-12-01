<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TamuOperator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TamuForgotPasswordController extends Controller
{
    public function sendOtp(Request $request)
    {
        $request->validate([
            'identity' => 'required|string',
        ]);

        $identity = trim($request->identity);
        $isEmail = filter_var($identity, FILTER_VALIDATE_EMAIL);

        $query = TamuOperator::query();
        if ($isEmail) {
            $query->where('email', $identity);
        } else {
            $query->where(function ($q) use ($identity) {
                $q->where('no_telp', $identity)
                    ->orWhere('username', $identity);
            });
        }

        $operator = $query->first();

        if (! $operator || ! $operator->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan atau tidak aktif.',
            ], 404);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $targetIdentity = $isEmail ? $operator->email : ($operator->no_telp ?: $operator->username);

        DB::connection('mysql_tamu')->table('password_resets_tamu')->where('identity', $targetIdentity)->delete();
        DB::connection('mysql_tamu')->table('password_resets_tamu')->insert([
            'identity' => $targetIdentity,
            'otp' => $otp,
            'created_at' => Carbon::now(),
        ]);

        $method = $isEmail ? 'email' : 'sms';

        if ($isEmail) {
            try {
                Mail::raw("Kode OTP verifikasi Lupa Password Buku Tamu Anda adalah: {$otp}. Berlaku selama 15 menit.", function ($msg) use ($operator) {
                    $msg->to($operator->email)->subject('Kode OTP Lupa Password - Buku Tamu');
                });
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim email OTP ke {$operator->email}: ".$e->getMessage());
            }
        }

        Log::info("OTP Buku Tamu [{$method}] untuk {$targetIdentity}: {$otp}");

        session(['tamu_otp_identity' => $targetIdentity]);

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP berhasil dikirim.',
            'method' => $method,
            'dev_otp' => app()->isLocal() ? $otp : null,
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|size:6',
        ]);

        $identity = session('tamu_otp_identity');
        $query = DB::connection('mysql_tamu')->table('password_resets_tamu')
            ->where('otp', $request->otp)
            ->where('created_at', '>=', Carbon::now()->subMinutes(15));

        if ($identity) {
            $query->where('identity', $identity);
        }

        $record = $query->first();

        if (! $record) {
            return response()->json([
                'success' => false,
                'message' => 'Kode verifikasi salah atau sudah kedaluwarsa.',
            ], 422);
        }

        session(['tamu_reset_verified_identity' => $record->identity]);

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP valid.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $identity = session('tamu_reset_verified_identity');

        if (! $identity) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi verifikasi telah berakhir. Silakan ulangi proses.',
            ], 403);
        }

        $operator = TamuOperator::where('email', $identity)
            ->orWhere('no_telp', $identity)
            ->orWhere('username', $identity)
            ->first();

        if (! $operator) {
            return response()->json([
                'success' => false,
                'message' => 'Operator tidak ditemukan.',
            ], 404);
        }

        $operator->update([
            'password' => Hash::make($request->password),
        ]);

        DB::connection('mysql_tamu')->table('password_resets_tamu')->where('identity', $identity)->delete();
        session()->forget(['tamu_otp_identity', 'tamu_reset_verified_identity']);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);
    }
}
