<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (! $user) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'USER_NOT_FOUND',
                        'message' => 'User pada token tidak ditemukan di database (token lama? Silakan logout lalu login ulang)',
                    ],
                ], 401);
            }
            Auth::setUser($user);
            if (! $user->is_active) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ACCOUNT_DEACTIVATED',
                        'message' => 'User account is deactivated',
                    ],
                ], 403);
            }
            if ($user->pegawai_id && (! $user->pegawai || $user->pegawai->statusPegawai?->nama_status === 'Nonaktif')) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'PEGAWAI_DEACTIVATED',
                        'message' => 'Pegawai account is deactivated',
                    ],
                ], 403);
            }
        } catch (TokenExpiredException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'TOKEN_EXPIRED',
                    'message' => 'Token has expired',
                ],
            ], 401);
        } catch (TokenInvalidException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'TOKEN_INVALID',
                    'message' => 'Invalid token',
                ],
            ], 401);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'TOKEN_ABSENT',
                    'message' => 'Token not provided',
                ],
            ], 401);
        }

        return $next($request);
    }
}
