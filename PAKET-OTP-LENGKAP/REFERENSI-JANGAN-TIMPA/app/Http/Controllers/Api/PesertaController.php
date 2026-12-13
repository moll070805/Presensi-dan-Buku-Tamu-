<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agama;
use App\Models\Pegawai;
use App\Models\PesertaMagang;
use App\Models\User;
use App\Rules\IndonesianPhone;
use App\Services\OcrService;
use App\Services\PesertaService;
use App\Services\UserAccountNotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PesertaController extends Controller
{
    protected $pesertaService;

    protected $ocrService;

    public function __construct(PesertaService $pesertaService, OcrService $ocrService)
    {
        $this->pesertaService = $pesertaService;
        $this->ocrService = $ocrService;
    }

    public function ocrStatus()
    {
        $status = $this->ocrService->status();

        return response()->json([
            'success' => true,
            'data' => $status,
        ]);
    }

    public function ocrKtp(Request $request)
    {
        try {
            $request->validate([
                'foto' => 'required|image|max:8192|mimes:jpg,jpeg,png',
                'target' => 'nullable|in:auto,peserta_magang,tamu',
                'debug' => 'nullable|boolean',
            ]);

            $data = $this->ocrService->scanKtp($request->file('foto'), $request->input('target'), $request->boolean('debug'));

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
            $msg = $e->getMessage();

            $payload = [
                'success' => false,
                'error' => [
                    'code' => str_starts_with($msg, 'SERVICE_DOWN') ? 'OCR_SERVICE_DOWN'
                        : (str_starts_with($msg, 'NOT_INSTALLED') ? 'OCR_NOT_INSTALLED'
                        : (str_starts_with($msg, 'UNREADABLE') ? 'OCR_UNREADABLE' : 'OCR_KTP_FAILED')),
                    'message' => $msg,
                ],
            ];
            if (! empty($e->rawLines)) {
                $payload['data'] = ['raw_lines' => $e->rawLines];
            }

            return response()->json($payload, $status);
        }
    }

    public function profile(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $this->pesertaService->getProfile($user->id);

            if (! $profile) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'PROFILE_NOT_FOUND',
                        'message' => 'Data peserta tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $profile,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GET_PROFILE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user();
            $validated = $request->validate([
                'nama_lengkap' => 'sometimes|string|min:3|max:100',
                'divisi' => 'sometimes|nullable|string|min:3|max:50',
                'jurusan' => 'sometimes|nullable|string|max:100',
                'bidang' => 'sometimes|nullable|string|max:100',
                'universitas' => 'sometimes|nullable|string|max:150',
                'tempat_lahir' => 'sometimes|nullable|string|max:100',
                'tanggal_lahir' => 'sometimes|nullable|date|date_format:Y-m-d|before:today',
                'alamat' => 'sometimes|nullable|string|max:500',
                'no_hp' => ['sometimes', 'nullable', 'string', new IndonesianPhone],
                'jenis_kelamin' => 'sometimes|in:L,P,Laki-laki,Perempuan',
                'agama_id' => ['sometimes', 'nullable', 'integer', Rule::exists('agama', 'agama_id')],
            ]);

            $result = $this->pesertaService->updateProfile($user->id, $validated);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UPDATE_FAILED',
                        'message' => 'Gagal update profil',
                    ],
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Profil berhasil diupdate',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UPDATE_PROFILE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function uploadFotoProfile(Request $request)
    {
        try {
            $request->validate([
                'foto' => 'required|image|max:2048|mimes:jpg,jpeg,png',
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

            $path = $this->pesertaService->uploadFotoProfile($peserta->id, $request->file('foto'));

            if (! $path) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UPLOAD_FAILED',
                        'message' => 'Gagal upload foto',
                    ],
                ], 400);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'foto_profil' => $path,
                ],
                'message' => 'Foto profil berhasil diupload',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UPLOAD_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function referensiAgama()
    {
        return response()->json(['success' => true, 'data' => Agama::orderBy('agama_id')->get()]);
    }

    public function referensiPembimbingDinas()
    {
        return response()->json(['success' => true, 'data' => Pegawai::with(['jabatan', 'unit'])->orderBy('nama')->limit(200)->get()]);
    }

    // Admin + peran absensi (pembimbing dibatasi ke binaannya, NIK selalu mask di list)
    public function listPeserta(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);
            $filters = $request->only(['status', 'verified', 'search', 'bidang', 'instansi', 'pembimbing_id']);

            if ($request->user() && $request->user()->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                $filters['pembimbing_id'] = $request->user()->id;
            }

            $result = $this->pesertaService->listPeserta($limit, $page, $filters);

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
                    'code' => 'LIST_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function storeByAdmin(Request $request)
    {
        try {
            $validated = $request->validate([
                'username' => 'required|string|min:3|max:50|unique:users,username',
                'password' => 'required|string|min:6',
                'email' => 'required|email|unique:users,email',
                'nama' => 'required|string|min:3|max:100',
                'nama_lengkap' => 'nullable|string|min:3|max:100',
                'no_hp' => [
                    'required',
                    'string',
                    'max:20',
                    new IndonesianPhone,
                    Rule::unique('users', 'no_telp')->where(fn ($q) => $q->where('role', 'peserta')),
                ],
                'nim' => 'required|string|min:5|max:20|unique:peserta_magang,nim',
                'employee_no' => 'nullable|string|max:50|unique:peserta_magang,employee_no',
                'nik' => 'nullable|string|size:16|regex:/^[0-9]+$/|unique:peserta_magang,nik',
                'tempat_lahir' => 'nullable|string|max:100',
                'tanggal_lahir' => 'nullable|date|date_format:Y-m-d|before:today',
                'alamat' => 'nullable|string|max:500',
                'divisi' => 'required|string|min:3|max:50',
                'jurusan' => 'nullable|string|max:100',
                'bidang' => 'nullable|string|max:100',
                'universitas' => 'nullable|string|max:150',
                'jenis_kelamin' => 'nullable|in:L,P,LAKI-LAKI,PEREMPUAN,Laki-laki,Perempuan',
                'agama_id' => 'nullable|integer|exists:agama,agama_id',
                'agama' => 'nullable|string|max:30',
                'pembimbing_dinas_id' => 'nullable|integer|exists:pegawai,pegawai_id',
                'pembimbing_lembaga' => 'nullable|string|max:100',
                'pembimbing_user_id' => 'nullable|integer|exists:users,id',
                'tanggal_mulai' => 'required|date|date_format:Y-m-d',
                'tanggal_selesai' => 'nullable|date|date_format:Y-m-d|after_or_equal:tanggal_mulai',
                'status' => 'nullable|in:aktif,selesai,nonaktif',
                'verified' => 'nullable|boolean',
                'foto_profil' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
                'foto_ktp' => 'nullable|image|max:8192|mimes:jpg,jpeg,png',
                'foto_wajah_depan' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
                'foto_wajah_kiri' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
                'foto_wajah_kanan' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
            ], [
                'divisi.required' => 'Divisi wajib dipilih.',
            ]);

            $peserta = $this->pesertaService->createByAdmin($validated, $request->file('foto_ktp'), [
                'foto_wajah_depan' => $request->file('foto_wajah_depan'),
                'foto_wajah_kiri' => $request->file('foto_wajah_kiri'),
                'foto_wajah_kanan' => $request->file('foto_wajah_kanan'),
            ], $request->file('foto_profil'));

            $notifyEmail = (bool) $request->input('notify_email', true);
            $notifyWhatsapp = (bool) $request->input('notify_whatsapp', true);
            $notifications = ['email' => 'not_requested', 'whatsapp' => 'not_requested'];
            if (($notifyEmail || $notifyWhatsapp) && $peserta->user) {
                $notifications = app(UserAccountNotificationService::class)->sendCreated(
                    $peserta->user,
                    $validated['password'],
                    $notifyEmail,
                    $notifyWhatsapp,
                );
            }

            return response()->json([
                'success' => true,
                'data' => $peserta->toMaskedArray(),
                'notifications' => $notifications,
                'message' => 'Peserta berhasil ditambahkan',
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'VALIDATION_FAILED', 'message' => $e->getMessage(), 'details' => $e->errors()],
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'CREATE_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function updatePeserta(Request $request, string $id)
    {
        try {
            $peserta = $this->pesertaService->getPesertaById($id);
            if (! $peserta) {
                return response()->json(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Peserta tidak ditemukan']], 404);
            }

            $validated = $request->validate([
                'nama_lengkap' => 'required|string|min:3|max:255',
                'no_hp' => ['nullable', 'string', 'max:20', new IndonesianPhone],
                'tempat_lahir' => 'nullable|string|max:100',
                'tanggal_lahir' => 'nullable|date|date_format:Y-m-d|before:today',
                'alamat' => 'nullable|string|max:500',
                'divisi' => 'required|string|min:3|max:50',
                'jurusan' => 'nullable|string|max:100',
                'bidang' => 'nullable|string|max:100',
                'universitas' => 'nullable|string|max:150',
                'jenis_kelamin' => 'nullable|in:L,P,LAKI-LAKI,PEREMPUAN,Laki-laki,Perempuan',
                'agama_id' => 'nullable|integer|exists:agama,agama_id',
                'pembimbing_dinas_id' => 'nullable|integer|exists:pegawai,pegawai_id',
                'pembimbing_lembaga' => 'nullable|string|max:255',
                'tanggal_mulai' => 'required|date|date_format:Y-m-d',
                'tanggal_selesai' => 'nullable|date|date_format:Y-m-d|after_or_equal:tanggal_mulai',
                'status' => 'required|in:aktif,selesai,nonaktif',
            ], [
                'divisi.required' => 'Divisi wajib dipilih.',
            ]);

            $this->pesertaService->updateByAdmin($id, $validated);

            return response()->json(['success' => true, 'message' => 'Data peserta berhasil diperbarui']);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'error' => ['code' => 'VALIDATION_FAILED', 'message' => 'Data tidak valid', 'details' => $e->errors()]], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => ['code' => 'UPDATE_FAILED', 'message' => 'Gagal memperbarui data peserta']], 500);
        }
    }

    public function uploadWajah(Request $request, string $id)
    {
        try {
            $request->validate([
                'foto_wajah_depan' => 'required|image|max:4096|mimes:jpg,jpeg,png',
                'foto_wajah_kiri' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
                'foto_wajah_kanan' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
            ]);
            $saved = $this->pesertaService->saveWajahFiles($id, [
                'foto_wajah_depan' => $request->file('foto_wajah_depan'),
                'foto_wajah_kiri' => $request->file('foto_wajah_kiri'),
                'foto_wajah_kanan' => $request->file('foto_wajah_kanan'),
            ]);

            return response()->json([
                'success' => true,
                'data' => $saved['paths'],
                'warning' => $saved['warning'],
                'message' => 'Wajah berhasil disimpan',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'VALIDATION_FAILED', 'message' => $e->getMessage(), 'details' => $e->errors()],
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'UPLOAD_WAJAH_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function detail(Request $request, string $id)
    {
        try {
            $withNik = $request->boolean('reveal_nik', false)
                && $request->user()
                && $request->user()->role === User::ROLE_ADMIN;
            $detail = $this->pesertaService->getDetail($id, $withNik);

            if (! $detail) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Peserta tidak ditemukan'],
                ], 404);
            }

            if ($request->user() && $request->user()->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                $owner = $detail['pembimbing_id'] ?? ($detail['pembimbing']['id'] ?? null);
                if ($owner !== $request->user()->id) {
                    return response()->json([
                        'success' => false,
                        'error' => ['code' => 'FORBIDDEN', 'message' => 'Bukan peserta binaan Anda'],
                    ], 403);
                }
            }

            return response()->json(['success' => true, 'data' => $detail]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'DETAIL_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function verifyPeserta(string $id)
    {
        try {
            $result = $this->pesertaService->verifyPeserta($id);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'VERIFY_FAILED',
                        'message' => 'Peserta tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Peserta berhasil diverifikasi',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VERIFY_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function updateStatus(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:aktif,selesai,nonaktif,ditolak',
            ]);

            $result = $this->pesertaService->updateStatus($id, $validated['status']);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UPDATE_FAILED',
                        'message' => 'Gagal update status atau peserta tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Status peserta berhasil diupdate',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UPDATE_STATUS_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    public function assignPembimbing(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'pembimbing_id' => 'nullable|uuid|exists:users,id',
            ]);

            $result = $this->pesertaService->assignPembimbing($id, $validated['pembimbing_id'] ?? null);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ASSIGN_FAILED',
                        'message' => 'Peserta tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pembimbing berhasil ditetapkan',
            ]);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'FEATURE_DISABLED') {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'FEATURE_DISABLED', 'message' => 'Fitur pembimbing nonaktif di skema ini'],
                ], 501);
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ASSIGN_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 400);
        }
    }

    public function deletePeserta(string $id)
    {
        try {
            $result = $this->pesertaService->deletePeserta($id);

            if (! $result) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DELETE_FAILED',
                        'message' => 'Peserta tidak ditemukan',
                    ],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Peserta berhasil dihapus',
            ]);

        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), '1451') || str_contains($e->getMessage(), '23000')) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FK_CONSTRAINT',
                        'message' => 'Gagal hapus: masih ada data terkait peserta. Hapus data terkait dulu lalu ulangi.',
                    ],
                ], 409);
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DELETE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
