<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FaceService;
use App\Services\PesertaService;
use Illuminate\Http\Request;

class FaceController extends Controller
{
    protected $faceService;

    protected $pesertaService;

    public function __construct(FaceService $faceService, PesertaService $pesertaService)
    {
        $this->faceService = $faceService;
        $this->pesertaService = $pesertaService;
    }

    public function registerFace(Request $request)
    {
        try {
            $request->validate([
                'foto' => 'required|image|max:2048|mimes:jpg,jpeg,png',
                'is_primary' => 'boolean',
            ]);

            $user = $request->user();
            $peserta = $this->pesertaService->getPesertaByUserId($user->id);

            if (! $peserta) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'PESERTA_NOT_FOUND',
                        'message' => 'Data peserta tidak ditemukan',
                    ],
                ], 404);
            }

            $result = $this->faceService->registerFace(
                $peserta->id,
                $request->file('foto'),
                $request->input('is_primary', false)
            );

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'REGISTER_FAILED',
                        'message' => 'Gagal registrasi wajah',
                    ],
                ], 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Registrasi wajah berhasil',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'REGISTER_FACE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function getFaces(Request $request)
    {
        try {
            $user = $request->user();
            $peserta = $this->pesertaService->getPesertaByUserId($user->id);

            if (! $peserta) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'PESERTA_NOT_FOUND',
                        'message' => 'Data peserta tidak ditemukan',
                    ],
                ], 404);
            }

            $faces = $this->faceService->getFacesByPeserta($peserta->id);

            return response()->json([
                'success' => true,
                'data' => $faces,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_FACES_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function deleteFace(string $id, Request $request)
    {
        try {
            $user = $request->user();
            $peserta = $this->pesertaService->getPesertaByUserId($user->id);

            if (! $peserta) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'PESERTA_NOT_FOUND',
                        'message' => 'Data peserta tidak ditemukan',
                    ],
                ], 404);
            }

            $faces = $this->faceService->getFacesByPeserta($peserta->id);
            if (! $faces->contains('id', $id)) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DELETE_FAILED',
                        'message' => 'Data wajah tidak ditemukan',
                    ],
                ], 404);
            }

            $result = $this->faceService->deleteFace($id);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DELETE_FAILED',
                        'message' => 'Data wajah tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data wajah berhasil dihapus',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DELETE_FACE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function setPrimary(string $id, Request $request)
    {
        try {
            $user = $request->user();
            $peserta = $this->pesertaService->getPesertaByUserId($user->id);

            if (! $peserta) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'PESERTA_NOT_FOUND',
                        'message' => 'Data peserta tidak ditemukan',
                    ],
                ], 404);
            }

            $result = $this->faceService->setPrimaryFace($peserta->id, $id);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'SET_PRIMARY_FAILED',
                        'message' => 'Gagal set wajah utama',
                    ],
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Wajah utama berhasil diupdate',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SET_PRIMARY_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function recognize(Request $request)
    {
        try {
            $request->validate([
                'foto' => 'required|image|max:2048|mimes:jpg,jpeg,png',
            ]);

            $result = $this->faceService->recognizeFace($request->file('foto'));

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FACE_NOT_RECOGNIZED',
                        'message' => 'Wajah tidak dikenali',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RECOGNIZE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
