<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Presensi\PresensiKeluarRequest;
use App\Http\Requests\Presensi\PresensiMasukRequest;
use App\Models\HariLibur;
use App\Services\PesertaService;
use App\Services\PresensiService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiController extends Controller
{
    protected $presensiService;

    protected $pesertaService;

    public function __construct(PresensiService $presensiService, PesertaService $pesertaService)
    {
        $this->presensiService = $presensiService;
        $this->pesertaService = $pesertaService;
    }

    public function presensiMasuk(PresensiMasukRequest $request)
    {
        try {
            $result = $this->presensiService->presensiMasuk($request->file('foto'), $request->input('peserta_id'));

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Presensi masuk berhasil',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'PRESENSI_MASUK_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function presensiKeluar(PresensiKeluarRequest $request)
    {
        try {
            $result = $this->presensiService->presensiKeluar(
                $request->input('presensi_id'),
                $request->file('foto')
            );

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Presensi keluar berhasil',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'PRESENSI_KELUAR_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function riwayat(Request $request)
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

            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);
            $date = $request->input('date');

            $result = $this->presensiService->getRiwayatPeserta($peserta->id, $limit, $page);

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
                    'code' => 'GET_RIWAYAT_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function today(Request $request)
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

            $presensi = $this->presensiService->getTodayPresensi($peserta->id);

            return response()->json([
                'success' => true,
                'data' => $presensi,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_TODAY_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function pengajuan(Request $request, string $jenis)
    {
        try {
            $jenis = strtolower($jenis);
            if (! in_array($jenis, ['izin', 'sakit', 'alpa'], true)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'INVALID_JENIS', 'message' => 'Jenis harus izin/sakit/alpa'],
                ], 404);
            }
            $filters = $request->only(['start_date', 'end_date', 'search', 'status']);
            if ($request->user() && $request->user()->role === \App\Models\User::ROLE_PEMBIMBING) {
                $filters['pembimbing_id'] = $request->user()->id;
            }

            $result = $this->presensiService->getPengajuan(
                $jenis,
                (int) $request->input('limit', 10),
                (int) $request->input('page', 1),
                $filters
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
                'error' => ['code' => 'GET_PENGAJUAN_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function catatPengajuan(Request $request)
    {
        try {
            $validated = $request->validate([
                'peserta_id' => 'required|exists:peserta_magang,peserta_id',
                'tanggal' => 'required|date_format:Y-m-d',
                'jenis' => 'required|in:izin,sakit,alpa,IZIN,SAKIT,ALPA',
                'keterangan' => 'nullable|string|max:500',
            ]);
            $row = $this->presensiService->catatPengajuan(
                $validated['peserta_id'], $validated['tanggal'], $validated['jenis'], $validated['keterangan'] ?? null, $request->user()
            );

            return response()->json(['success' => true, 'data' => $row, 'message' => 'Pengajuan dicatat'], 201);
        } catch (\Exception $e) {
            $code = (int) $e->getCode();

            return response()->json([
                'success' => false,
                'error' => ['code' => 'CATAT_PENGAJUAN_FAILED', 'message' => $e->getMessage()],
            ], in_array($code, [400, 404, 422]) ? $code : 500);
        }
    }

    public function hapusPengajuan(Request $request, string $id)
    {
        try {
            if (! $this->presensiService->hapusPengajuan($id, $request->user())) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Pengajuan tidak ditemukan'],
                ], 404);
            }

            return response()->json(['success' => true, 'message' => 'Pengajuan dihapus']);
        } catch (\Exception $e) {
            $code = (int) $e->getCode();

            return response()->json([
                'success' => false,
                'error' => ['code' => 'HAPUS_FAILED', 'message' => $e->getMessage()],
            ], in_array($code, [400, 404, 422]) ? $code : 500);
        }
    }
    public function putusanPengajuan(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'putusan' => 'required|in:Disetujui,Ditolak,Menunggu,disetujui,ditolak,menunggu',
            ]);
            $putusan = ucfirst(strtolower($validated['putusan']));
            if (! $this->presensiService->putusanPengajuan($id, $putusan, $request->user())) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Pengajuan tidak ditemukan'],
                ], 404);
            }

            return response()->json(['success' => true, 'message' => 'Putusan disimpan: '.$putusan]);
        } catch (\Exception $e) {
            $code = (int) $e->getCode();

            return response()->json([
                'success' => false,
                'error' => ['code' => 'PUTUSAN_FAILED', 'message' => $e->getMessage()],
            ], in_array($code, [400, 404, 422]) ? $code : 500);
        }
    }

    // Admin only methods
    public function laporan(Request $request)
    {
        try {
            $request->validate([
                'start_date' => 'required|date|date_format:Y-m-d',
                'end_date' => 'required|date|date_format:Y-m-d|after_or_equal:start_date',
            ]);

            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);

            $result = $this->presensiService->getLaporanPresensi(
                $request->input('start_date'),
                $request->input('end_date'),
                $limit,
                $page,
                $request->only(['status', 'peserta_id', 'bidang', 'instansi', 'search'])
            );
            $rows = collect($result->items());
            $holidays = HariLibur::where('is_active', true)
                ->whereBetween('tanggal', [$request->input('start_date'), $request->input('end_date')])
                ->get(['tanggal', 'nama', 'jenis'])
                ->map(fn ($holiday) => [
                    'tanggal' => Carbon::parse($holiday->tanggal)->toDateString(),
                    'hari' => Carbon::parse($holiday->tanggal)->locale('id')->dayName,
                    'jenis' => $holiday->jenis,
                    'keterangan' => $holiday->nama,
                ]);

            return response()->json([
                'success' => true,
                'data' => $rows->values(),
                'holidays' => $holidays->sortBy('tanggal')->values(),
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
                    'code' => 'GET_LAPORAN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
