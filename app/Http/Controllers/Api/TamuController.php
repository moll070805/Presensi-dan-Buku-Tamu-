<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kunjungan\KunjunganRequest;
use App\Http\Requests\Kunjungan\TamuRequest;
use App\Services\FaceService;
use App\Services\OcrService;
use App\Services\TamuService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TamuController extends Controller
{
    protected $tamuService;

    protected $faceService;

    protected $ocrService;

    public function __construct(TamuService $tamuService, FaceService $faceService, OcrService $ocrService)
    {
        $this->tamuService = $tamuService;
        $this->faceService = $faceService;
        $this->ocrService = $ocrService;
    }

    public function ocrKtpTamu(Request $request)
    {
        try {
            $request->validate([
                'foto' => 'required|image|max:8192|mimes:jpg,jpeg,png',
                'debug' => 'nullable|boolean',
            ]);

            $data = $this->ocrService->scanKtp($request->file('foto'), 'tamu', $request->boolean('debug'));

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'KTP terbaca. Periksa lalu lengkapi data yang kurang.',
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            $code = (int) $e->getCode();
            $status = in_array($code, [400, 404, 422, 503]) ? $code : 500;

            $payload = [
                'success' => false,
                'error' => ['code' => 'OCR_KTP_FAILED', 'message' => $e->getMessage()],
            ];
            if (! empty($e->rawLines)) {
                $payload['data'] = ['raw_lines' => $e->rawLines];
            }

            return response()->json($payload, $status);
        }
    }

    public function registerFace(string $id, Request $request)
    {
        try {
            $request->validate([
                'foto' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
                'foto_wajah_depan' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
                'foto_wajah_kiri' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
                'foto_wajah_kanan' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
                'is_primary' => 'boolean',
            ]);

            $result = $this->faceService->registerTamuFaces(
                $id,
                [
                    'foto_wajah_depan' => $request->file('foto_wajah_depan', $request->file('foto')),
                    'foto_wajah_kiri' => $request->file('foto_wajah_kiri'),
                    'foto_wajah_kanan' => $request->file('foto_wajah_kanan'),
                ],
                $request->boolean('is_primary', true)
            );

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'TAMU_NOT_FOUND', 'message' => 'Data tamu tidak ditemukan'],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Wajah tamu berhasil didaftarkan',
            ]);
        } catch (\Exception $e) {
            $code = (int) $e->getCode();
            $status = in_array($code, [400, 404, 422]) ? $code : 500;

            return response()->json([
                'success' => false,
                'error' => ['code' => 'REGISTER_TAMU_FACE_FAILED', 'message' => $e->getMessage()],
            ], $status);
        }
    }

    public function listFaces(string $id)
    {
        try {
            $tamu = $this->tamuService->getTamuById($id);
            if (! $tamu) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'TAMU_NOT_FOUND', 'message' => 'Data tamu tidak ditemukan'],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $this->faceService->getFacesByTamu($id),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'GET_TAMU_FACES_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function createTamu(TamuRequest $request)
    {
        try {
            $data = $request->validated();
            foreach (['foto', 'foto_wajah_depan', 'foto_wajah_kiri', 'foto_wajah_kanan'] as $key) {
                if ($request->hasFile($key)) {
                    $data[$key] = $request->file($key);
                }
            }
            $tamu = $this->tamuService->createTamu($data);

            return response()->json([
                'success' => true,
                'data' => $tamu,
                'warning' => $tamu->face_warning ?? null,
                'message' => 'Data tamu berhasil ditambahkan',
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CREATE_TAMU_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function getTamu(string $id)
    {
        try {
            $tamu = $this->tamuService->getTamuById($id);

            if (! $tamu) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'TAMU_NOT_FOUND',
                        'message' => 'Data tamu tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $tamu,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_TAMU_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function updateTamu(string $id, TamuRequest $request)
    {
        try {
            $data = $request->validated();
            foreach (['foto', 'foto_wajah_depan', 'foto_wajah_kiri', 'foto_wajah_kanan'] as $key) {
                if ($request->hasFile($key)) {
                    $data[$key] = $request->file($key);
                }
            }
            $result = $this->tamuService->updateTamu($id, $data);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UPDATE_FAILED',
                        'message' => 'Data tamu tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data tamu berhasil diupdate',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UPDATE_TAMU_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function deleteTamu(string $id)
    {
        try {
            $result = $this->tamuService->deleteTamu($id);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DELETE_FAILED',
                        'message' => 'Data tamu tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data tamu berhasil dihapus',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DELETE_TAMU_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function listTamu(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);
            $search = $request->input('search');

            $result = $this->tamuService->listTamu($limit, $page, $search);

            return response()->json([
                'success' => true,
                'data' => $result->items(),
                'pagination' => [
                    'current_page' => $result->currentPage(),
                    'per_page' => $result->perPage(),
                    'total' => $result->total(),
                    'last_page' => $result->lastPage(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'LIST_TAMU_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function inputKunjungan(KunjunganRequest $request)
    {
        try {
            $user = $request->user();
            $data = $request->validated();
            foreach (['foto', 'foto_wajah_depan', 'foto_wajah_kiri', 'foto_wajah_kanan'] as $key) {
                if ($request->hasFile($key)) {
                    $data[$key] = $request->file($key);
                }
            }
            $result = $this->tamuService->inputKunjungan(
                $data,
                $user ? $user->id : null
            );

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Kunjungan berhasil dicatat',
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INPUT_KUNJUNGAN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function inputKunjunganPublik(KunjunganRequest $request)
    {
        try {
            $data = $request->validated();
            foreach (['foto', 'foto_wajah_depan', 'foto_wajah_kiri', 'foto_wajah_kanan'] as $key) {
                if ($request->hasFile($key)) {
                    $data[$key] = $request->file($key);
                }
            }
            $result = $this->tamuService->inputKunjungan(
                $data,
                null
            );

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Kunjungan berhasil dicatat, silakan lapor ke resepsionis',
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INPUT_KUNJUNGAN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function updateKeluar(Request $request, string $id)
    {
        try {
            $request->validate([
                'catatan' => 'nullable|string',
            ]);

            $result = $this->tamuService->updateKeluar($id, $request->input('catatan'));

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UPDATE_FAILED',
                        'message' => 'Kunjungan tidak ditemukan atau sudah keluar',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Waktu keluar berhasil diupdate',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UPDATE_KELUAR_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function getKunjungan(string $id)
    {
        try {
            $kunjungan = $this->tamuService->getKunjunganById($id);

            if (! $kunjungan) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'KUNJUNGAN_NOT_FOUND',
                        'message' => 'Data kunjungan tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $kunjungan,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_KUNJUNGAN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function listKunjungan(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);
            $filters = $request->only(['tamu_id', 'start_date', 'end_date', 'is_active', 'search']);

            $result = $this->tamuService->listKunjungan($limit, $page, $filters);

            return response()->json([
                'success' => true,
                'data' => $result->items(),
                'pagination' => [
                    'current_page' => $result->currentPage(),
                    'per_page' => $result->perPage(),
                    'total' => $result->total(),
                    'last_page' => $result->lastPage(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'LIST_KUNJUNGAN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function riwayatTamu(string $tamuId, Request $request)
    {
        try {
            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);

            $result = $this->tamuService->getRiwayatTamu($tamuId, $limit, $page);

            return response()->json([
                'success' => true,
                'data' => $result->items(),
                'pagination' => [
                    'current_page' => $result->currentPage(),
                    'per_page' => $result->perPage(),
                    'total' => $result->total(),
                    'last_page' => $result->lastPage(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_RIWAYAT_TAMU_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function activeToday()
    {
        try {
            $kunjungan = $this->tamuService->getActiveKunjunganToday();

            return response()->json([
                'success' => true,
                'data' => $kunjungan,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_ACTIVE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function laporanKunjungan(Request $request)
    {
        try {
            $request->validate([
                'start_date' => 'required|date|date_format:Y-m-d',
                'end_date' => 'required|date|date_format:Y-m-d|after_or_equal:start_date',
            ]);

            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);

            $result = $this->tamuService->getLaporanKunjungan(
                $request->input('start_date'),
                $request->input('end_date'),
                $limit,
                $page
            );

            return response()->json([
                'success' => true,
                'data' => $result->items(),
                'pagination' => [
                    'current_page' => $result->currentPage(),
                    'per_page' => $result->perPage(),
                    'total' => $result->total(),
                    'last_page' => $result->lastPage(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_LAPORAN_KUNJUNGAN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
