<?php

namespace App\Http\Middleware;

use App\Models\TamuOperator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtTamuMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $payload = JWTAuth::parseToken()->getPayload();
            if (($payload->get('guard') ?? null) !== 'tamu') {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'WRONG_GUARD', 'message' => 'Token bukan operator buku tamu'],
                ], 401);
            }
            $operator = TamuOperator::find($payload->get('sub'));
            if (! $operator) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'OPERATOR_NOT_FOUND', 'message' => 'Operator tidak ditemukan, silakan login ulang'],
                ], 401);
            }
            if (! $operator->is_active) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'ACCOUNT_DEACTIVATED', 'message' => 'Akun operator dinonaktifkan'],
                ], 403);
            }
            Auth::setUser($operator);
            $request->setUserResolver(fn () => $operator);
        } catch (TokenExpiredException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TOKEN_EXPIRED', 'message' => 'Token kedaluwarsa, silakan login ulang'],
            ], 401);
        } catch (TokenInvalidException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TOKEN_INVALID', 'message' => 'Token tidak valid'],
            ], 401);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TOKEN_ABSENT', 'message' => 'Token tidak ditemukan'],
            ], 401);
        }

        return $next($request);
    }
}
