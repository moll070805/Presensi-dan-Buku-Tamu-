<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Presensi\PresensiKeluarRequest;
use App\Http\Requests\Presensi\PresensiMasukRequest;
use App\Models\HariLibur;
use App\Models\PesertaMagang;
use App\Models\Presensi;
use App\Models\User;
use App\Repositories\PresensiRepository;
use App\Services\KabidBidangResolver;
use App\Services\PesertaService;
use App\Services\PresensiService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class PresensiController extends Controller
{
    protected $presensiService;

    protected $pesertaService;

    protected $presensiRepo;

    public function __construct(PresensiService $presensiService, PesertaService $pesertaService, PresensiRepository $presensiRepo)
    {
        $this->presensiService = $presensiService;
        $this->pesertaService = $pesertaService;
        $this->presensiRepo = $presensiRepo;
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
            $user = $request->user();
            if ($user && $user->role === User::ROLE_PEMBIMBING) {
                $filters['pembimbing_id'] = $user->id;
            }

            $result = $this->presensiService->getPengajuan(
                $jenis,
                (int) $request->input('limit', 10),
                (int) $request->input('page', 1),
                $filters,
                $user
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
            // Mode tanggal tunggal (presensi harian per tanggal tertentu)
            if ($request->has('tanggal')) {
                $request->validate([
                    'tanggal' => 'required|date|date_format:Y-m-d',
                ]);

                $tanggal = $request->input('tanggal');
                $startDate = $tanggal;
                $endDate = $tanggal;

                $limit = (int) $request->input('limit', 1000);
                $page = (int) $request->input('page', 1);

                $user = $request->user();

                // Pembimbing hanya boleh melihat peserta binaannya.
                if ($user && $user->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                    $filters = $request->only(['status', 'peserta_id', 'bidang', 'instansi', 'search']);
                    $filters['pembimbing_id'] = $user->id;
                } else {
                    $filters = $request->only(['status', 'peserta_id', 'bidang', 'instansi', 'search']);
                }

                $result = $this->presensiService->getLaporanPresensi(
                    $startDate,
                    $endDate,
                    $limit,
                    $page,
                    $filters,
                    'asc',
                    $user
                );
                $rows = collect($result->items());
                $holidays = HariLibur::where('is_active', true)
                    ->whereDate('tanggal', $tanggal)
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
                    'meta' => [
                        'tanggal' => $tanggal,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                    ],
                ]);
            }

            $perIndividu = (bool) $request->input('peserta_id');

            if ($perIndividu) {
                $request->validate([
                    'peserta_id' => 'required|integer|exists:peserta_magang,peserta_id',
                    'bulan' => 'required|integer|min:1|max:12',
                    'tahun' => 'nullable|integer|min:2000|max:2100',
                ]);

                $pesertaId = (int) $request->input('peserta_id');
                $bulan = (int) $request->input('bulan');
                $tahun = (int) $request->input('tahun');

                // Jika tahun tidak dipilih, ambil tahun terakhir yang memiliki data presensi peserta di database.
                if (! $tahun) {
                    $latest = Presensi::where('peserta_id', $pesertaId)
                        ->whereNotNull('waktu_in')
                        ->max('waktu_in');
                    $tahun = $latest ? Carbon::parse($latest)->year : now()->year;
                }

                $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
                $endDate = Carbon::parse($startDate)->endOfMonth()->toDateString();

                $limit = (int) $request->input('limit', 1000);
                $page = (int) $request->input('page', 1);

                $user = $request->user();

                // Pembimbing hanya boleh melihat peserta binaannya.
                if ($user && $user->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                    $binaanIds = $user->pesertaBinaan()->pluck('peserta_id')->all();
                    if (! in_array($pesertaId, $binaanIds, true)) {
                        return response()->json([
                            'success' => false,
                            'error' => [
                                'code' => 'FORBIDDEN',
                                'message' => 'Bukan peserta binaan Anda',
                            ],
                        ], 403);
                    }
                }

                $result = $this->presensiService->getLaporanLengkap(
                    $pesertaId,
                    $startDate,
                    $endDate,
                    $user
                );

                $rows = collect($result['rows'] ?? [])->values();
                $peserta = $result['peserta'];
                $summary = $result['summary'] ?? [];

                return response()->json([
                    'success' => true,
                    'data' => $rows,
                    'holidays' => collect([]),
                    'pagination' => [
                        'current_page' => 1,
                        'per_page' => 1000,
                        'total' => count($rows),
                        'last_page' => 1,
                    ],
                    'meta' => [
                        'peserta_id' => $pesertaId,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'peserta' => $peserta ? [
                            'id' => $peserta->peserta_id,
                            'nama_lengkap' => $peserta->nama,
                            'nim' => $peserta->nim,
                            'nama_lembaga' => $peserta->nama_lembaga,
                            'program_studi' => $peserta->program_studi,
                            'bidang_magang' => $peserta->bidang_magang,
                            'periode_mulai' => $peserta->periode_mulai,
                            'periode_selesai' => $peserta->periode_selesai,
                            'pembimbing_id' => $peserta->getPembimbingIdSafe(),
                            'pembimbing' => $peserta->pembimbing ? [
                                'nama_lengkap' => $peserta->pembimbing->nama_lengkap,
                                'nip' => $peserta->pembimbing->pegawai?->nip ?: null,
                                'username' => $peserta->pembimbing->username,
                            ] : null,
                        ] : null,
                    ],
                    'summary' => $summary,
                ]);
            }

            // Mode lama (kompatibel pemanggil existing): filter rentang tanggal.
            $request->validate([
                'start_date' => 'required|date|date_format:Y-m-d',
                'end_date' => 'required|date|date_format:Y-m-d|after_or_equal:start_date',
            ]);

            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);

            $user = $request->user();
            $result = $this->presensiService->getLaporanPresensi(
                $request->input('start_date'),
                $request->input('end_date'),
                $limit,
                $page,
                $request->only(['status', 'peserta_id', 'bidang', 'instansi', 'search']),
                'asc',
                $user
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

    public function laporanPdf(Request $request)
    {
        try {
            $user = $request->user();

            if ($request->has('start_date') && $request->has('end_date')) {
                $request->validate([
                    'peserta_id' => 'required|integer|exists:peserta_magang,peserta_id',
                    'start_date' => 'required|date|after_or_equal:today',
                    'end_date' => 'required|date|after_or_equal:start_date',
                ]);

                $start_date_string = $request->input('start_date');
                $end_date_string = $request->input('end_date');
            } elseif ($request->has('bulan') && $request->has('tahun')) {
                $request->validate([
                    'peserta_id' => 'required|integer|exists:peserta_magang,peserta_id',
                    'bulan' => 'required|integer|min:1|max:12',
                    'tahun' => 'nullable|integer|min:2000|max:2100',
                ]);

                $pesertaId = (int) $request->input('peserta_id');
                $bulan = (int) $request->input('bulan');
                $tahun = (int) $request->input('tahun');

                if (! $tahun) {
                    $latest = Presensi::where('peserta_id', $pesertaId)
                        ->whereNotNull('waktu_in')
                        ->max('waktu_in');
                    $tahun = $latest ? Carbon::parse($latest)->year : now()->year;
                }

                $start_date_string = sprintf('%04d-%02d-01', $tahun, $bulan);
                $end_date_string = Carbon::parse($start_date_string)->endOfMonth()->toDateString();
            } else {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_PARAMETERS',
                        'message' => 'Parameter tanggal tidak valid. Gunakan start_date/end_date atau bulan/tahun.',
                    ],
                ], 400);
            }

            $pesertaId = (int) $request->input('peserta_id');

            $startDate = Carbon::parse($start_date_string)->startOfDay();
            $endDate = Carbon::parse($end_date_string)->endOfDay();

            $result = $this->presensiService->getLaporanLengkap(
                $pesertaId,
                $startDate,
                $endDate,
                $user
            );

            $peserta = $result['peserta'];
            $rows = $result['rows'] ?? [];
            $summary = $result['summary'] ?? [];

            if (! $peserta) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'PESERTA_NOT_FOUND',
                        'message' => 'Peserta tidak ditemukan',
                    ],
                ], 404);
            }

            $hariKerjaEfektif = $summary['total_kerja'] ?? 0;
            $persenKehadiran = $summary['persen'] ?? 0;

            $namaPeserta = $peserta->nama_lengkap ?: $peserta->nama ?: 'peserta';

            $start_date_display = $startDate->copy()->locale('id')->isoFormat('D MMMM Y');
            $end_date_display = $endDate->copy()->locale('id')->isoFormat('D MMMM Y');

            $pembimbing = $peserta->pembimbing;
            $pembimbing_nama = $pembimbing ? ($pembimbing->nama_lengkap ?: $pembimbing->username) : 'Belum ditetapkan';
            $pembimbing_nip = '-';
            if ($pembimbing && $pembimbing->pegawai) {
                $pembimbing_nip = $pembimbing->pegawai->nip ?? '-';
            }

            $pembimbing_nama_display = str_replace('\n', '<br>', $pembimbing_nama);
            $pembimbing_nip_display = $pembimbing_nip;

            $kepalaBidang = User::where('role', User::ROLE_KABID)
                ->where('is_active', true)
                ->whereHas('pegawai', function ($q) {
                    $q->whereHas('jabatan', function ($jabat) {
                        $jabat->where('nama_jabatan', 'Kepala Bidang');
                    });
                })
                ->with('pegawai.jabatan')
                ->first();

            if ($kepalaBidang) {
                $kepalaBidang_nama = $kepalaBidang->nama_lengkap ?? '-';
                $kepalaBidang_nip = $kepalaBidang->pegawai->nip ?? '-';
                $kepalaBidang_nip_display = $kepalaBidang_nip;
            } else {
                $kepalaBidang_nama = '-';
                $kepalaBidang_nip = '-';
                $kepalaBidang_nip_display = '-';
            }

           $namaFile = 'Rekapitulasi_Presensi_'
              .$namaPeserta
              .'_'
              .$start_date_display
              .'_sd_'
              .$end_date_display;

            $namaFile = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $namaFile);
            $namaFile = trim($namaFile, '_').'.pdf';

            $html = View::make('admin.laporan_pdf', [
                'peserta' => $peserta,
                'rows' => $rows,
                'summary' => $summary,
                'start_date_display' => $start_date_display,
                'end_date_display' => $end_date_display,
                'pembimbing_nama' => $pembimbing_nama_display,
                'pembimbing_nip' => $pembimbing_nip_display,
                'kepalaBidang_nama' => $kepalaBidang_nama,
                'kepalaBidang_nip' => $kepalaBidang_nip_display,
                'hariKerjaEfektif' => $hariKerjaEfektif,
                'persenKehadiran' => $persenKehadiran,
            ])->render();

            $dompdf = new Dompdf;
            $dompdf->loadHtml($html);
            $dompdf->setPaper('letter', 'portrait');
            $dompdf->render();

            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$namaFile.'"',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_LAPORAN_PDF_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function editStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|in:hadir,terlambat,izin,sakit,alpa',
                'peserta_id' => 'nullable|integer|exists:peserta_magang,peserta_id',
                'tanggal' => 'nullable|date|date_format:Y-m-d',
            ]);

            $pesertaId = $request->input('peserta_id');
            $tanggal = $request->input('tanggal');
            $isNewCorrection = ($id == '0' || $id == 0);

            if ($isNewCorrection) {
                if (! $pesertaId || ! $tanggal) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'VALIDATION_FAILED', 'message' => 'Peserta dan tanggal wajib diisi untuk koreksi status.'],
                    ], 422);
                }

                $startOfDay = Carbon::parse($tanggal)->setTimezone('Asia/Jakarta')->startOfDay()->toDateTimeString();
                $endOfDay = Carbon::parse($tanggal)->setTimezone('Asia/Jakarta')->endOfDay()->toDateTimeString();

                $presensi = Presensi::where('peserta_id', $pesertaId)
                    ->whereBetween('waktu_in', [$startOfDay, $endOfDay])
                    ->first();
            } else {
                $presensi = Presensi::find($id);
                if (! $presensi) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'NOT_FOUND', 'message' => 'Data presensi tidak ditemukan.'],
                    ], 404);
                }
            }

            $user = $request->user();

            // Pembimbing hanya boleh mengedit peserta binaannya.
            if ($user && $user->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                $pesertaOwner = $presensi->peserta;
                if ($pesertaOwner && $pesertaOwner->pembimbing_user_id !== $user->id) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'FORBIDDEN', 'message' => 'Bukan peserta binaan Anda.'],
                    ], 403);
                }
            }

            // Hanya baris pengajuan IZIN|/SAKIT| yang disetujui tidak boleh diubah langsung (lewati pengajuan).
            // Alpa dapat diubah langsung oleh admin yang berwenang melalui koreksi.
            $cat = (string) ($presensi->catatan_masuk ?? $presensi->catatan ?? '');
            if (str_starts_with($cat, 'IZIN|Disetujui|') || str_starts_with($cat, 'SAKIT|Disetujui|')) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'UNPROCESSABLE', 'message' => 'Status izin/sakit yang sudah disetujui diatur melalui pengajuan, tidak bisa diubah langsung.'],
                ], 422);
            }

            $status = $request->input('status');
            $adminName = $user ? ($user->nama_lengkap ?: $user->username) : 'Admin';
            $update = [];

            match ($status) {
                'hadir' => $update = [
                    'status' => 'masuk',
                    'catatan_masuk' => null,
                    'catatan' => null,
                    'is_terlambat' => false,
                    'terlambat_menit' => null,
                ],
                'terlambat' => $update = [
                    'status' => 'terlambat',
                    'catatan_masuk' => 'Terlambat|Disetujui|Diubah manual',
                    'catatan' => 'Terlambat|Disetujui|Diubah manual',
                    'is_terlambat' => true,
                    'terlambat_menit' => null,
                ],
                'izin' => $update = [
                    'status' => 'IZIN',
                    'catatan_masuk' => 'IZIN|Disetujui|Koreksi admin: '.$adminName,
                    'catatan' => 'IZIN|Disetujui|Koreksi admin: '.$adminName,
                    'is_terlambat' => false,
                    'terlambat_menit' => null,
                ],
                'sakit' => $update = [
                    'status' => 'SAKIT',
                    'catatan_masuk' => 'SAKIT|Disetujui|Koreksi admin: '.$adminName,
                    'catatan' => 'SAKIT|Disetujui|Koreksi admin: '.$adminName,
                    'is_terlambat' => false,
                    'terlambat_menit' => null,
                ],
                'alpa' => $update = [
                    'status' => 'ALPA',
                    'catatan_masuk' => 'ALPA|Disetujui|Koreksi admin: '.$adminName,
                    'catatan' => 'ALPA|Disetujui|Koreksi admin: '.$adminName,
                    'is_terlambat' => false,
                    'terlambat_menit' => null,
                ],
            };

            if ($isNewCorrection && ! $presensi) {
                $presensi = new Presensi;
                $presensi->peserta_id = $pesertaId;
                $presensi->waktu_in = $startOfDay;
                $presensi->waktu_out = null;
                $presensi->foto_in = null;
                $presensi->foto_out = null;
            }

            foreach ($update as $key => $value) {
                $presensi->{$key} = $value;
            }
            $presensi->save();

            return response()->json([
                'success' => true,
                'message' => 'Status presensi berhasil diperbarui.',
                'data' => ['id' => $presensi->id, 'status' => $status, 'peserta_id' => $pesertaId, 'tanggal' => $tanggal],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'EDIT_STATUS_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
