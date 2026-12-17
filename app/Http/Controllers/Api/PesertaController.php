<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agama;
use App\Models\IdentitasHikvision;
use App\Models\Pegawai;
use App\Models\PesertaMagang;
use App\Models\User;
use App\Services\KabidBidangResolver;
use App\Services\OcrService;
use App\Services\PesertaService;
use App\Services\UserAccountNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PesertaController extends Controller
{
    protected $pesertaService;

    protected $ocrService;

    protected $accountNotification;

    /**
     * Jalur kirim ulang yang MENIMPA wajah lama baru aktif sejak tanggal ini.
     * Sinkron sebelum itu hanya mencatat "sudah ada" tanpa mengganti, jadi tidak layak dipercaya.
     */
    protected const SINKRON_TERVERIFIKASI = '2026-11-29 00:00:00';

    public function __construct(PesertaService $pesertaService, OcrService $ocrService, UserAccountNotificationService $accountNotification, KabidBidangResolver $kabidBidangResolver)
    {
        $this->pesertaService = $pesertaService;
        $this->ocrService = $ocrService;
        $this->accountNotification = $accountNotification;
        $this->kabidBidangResolver = $kabidBidangResolver;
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
                'divisi' => 'sometimes|string|min:3|max:50',
                'jurusan' => 'sometimes|nullable|string|max:100',
                'bidang' => 'sometimes|nullable|string|max:100',
                'universitas' => 'sometimes|nullable|string|max:150',
                'tempat_lahir' => 'sometimes|nullable|string|max:100',
                'tanggal_lahir' => 'sometimes|nullable|date|date_format:Y-m-d|before:today',
                'alamat' => 'sometimes|nullable|string|max:500',
                // validate() hanya mengembalikan key yang punya aturan. Tanpa tiga baris ini,
                // perubahan jenis kelamin, agama, dan pembimbing lembaga dari halaman profil
                // peserta terbaca oleh browser tetapi dibuang sebelum sampai ke service.
                'jenis_kelamin' => 'sometimes|nullable|in:L,P,LAKI-LAKI,PEREMPUAN,Laki-laki,Perempuan',
                'agama_id' => 'sometimes|nullable|integer|exists:agama,agama_id',
                'pembimbing_lembaga' => 'sometimes|nullable|string|max:100',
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

    public function referensiPegawai()
    {
        return response()->json(['success' => true, 'data' => Pegawai::with(['jabatan', 'unit', 'statusPegawai', 'user'])->orderBy('nama')->limit(200)->get()]);
    }

    public function referensiPembimbing()
    {
        return response()->json(['success' => true, 'data' => User::where('role', User::ROLE_PEMBIMBING)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'username'])]);
    }

    // Admin + peran absensi (pembimbing dibatasi ke binaannya, Kabid dibatasi ke bidang, NIK selalu mask di list)
    public function listPeserta(Request $request)
    {
        try {
            $limit = $request->input('limit', 10);
            $page = $request->input('page', 1);
            $filters = $request->only(['status', 'verified', 'search', 'bidang', 'instansi', 'pembimbing_id']);

            $user = $request->user();

            // Pembimbing filter: hanya binaannya
            if ($user && $user->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                $filters['pembimbing_id'] = $user->id;
            }

            // Kabid filter: hanya bidangnya
            if ($user && $user->role === User::ROLE_KABID) {
                $bidang = $this->kabidBidangResolver->getBidangForUser($user);
                if ($bidang) {
                    $filters['bidang'] = $bidang;
                }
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
                'nama_lengkap' => 'required|string|min:3|max:100',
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
                'pembimbing_user_id' => 'nullable|integer|exists:users,id',
                'pembimbing_lembaga' => 'nullable|string|max:100',
                'tanggal_mulai' => 'required|date|date_format:Y-m-d',
                'tanggal_selesai' => 'nullable|date|date_format:Y-m-d|after_or_equal:tanggal_mulai',
                'foto_ktp' => 'nullable|image|max:8192|mimes:jpg,jpeg,png',
                'foto_wajah_depan' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
                'foto_wajah_kiri' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
                'foto_wajah_kanan' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
                'no_telp' => 'nullable|string|max:30',
                'notify_email' => 'sometimes|boolean',
                'notify_whatsapp' => 'sometimes|boolean',
            ]);

            $plainPassword = $validated['password'];
            $notifyEmail = $request->boolean('notify_email', true);
            $notifyWhatsapp = $request->boolean('notify_whatsapp', true);
            unset($validated['notify_email'], $validated['notify_whatsapp']);

            $peserta = $this->pesertaService->createByAdmin($validated, $request->file('foto_ktp'), [
                'foto_wajah_depan' => $request->file('foto_wajah_depan'),
                'foto_wajah_kiri' => $request->file('foto_wajah_kiri'),
                'foto_wajah_kanan' => $request->file('foto_wajah_kanan'),
            ]);
            $enroll = null;
            if ($request->hasFile('foto_wajah_depan')) {
                $enroll = $this->pesertaService->enrollToTerminal($peserta->peserta_id);
            }

            $notifications = app(UserAccountNotificationService::class)->sendCreated($peserta->user, $plainPassword, $notifyEmail, $notifyWhatsapp);

            return response()->json([
                'success' => true,
                'data' => array_merge($peserta->toMaskedArray(), ['enroll' => $enroll]),
                'message' => $enroll && ($enroll['ok'] ?? false)
                    ? 'Peserta berhasil ditambahkan, wajah terkirim ke terminal — langsung bisa tap absensi'
                    : 'Peserta berhasil ditambahkan'.($enroll ? ', tapi wajah BELUM masuk terminal: '.($enroll['message'] ?? 'cek koneksi') : ' (lanjut ke langkah wajah)'),
                'notifications' => $notifications,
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
                'data' => array_merge($saved['paths'], ['enroll' => $saved['enroll'] ?? null]),
                'warning' => $saved['warning'],
                'message' => 'Wajah berhasil disimpan'.(isset($saved['enroll']) ? ($saved['enroll']['ok'] ? ', terkirim ke terminal' : ', gagal kirim ke terminal: '.($saved['enroll']['message'] ?? 'cek koneksi')) : ''),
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

            $enroll = $this->pesertaService->lastEnrollResult();

            return response()->json([
                'success' => true,
                'data' => ['enroll' => $enroll],
                'message' => $enroll && ($enroll['ok'] ?? false)
                    ? 'Peserta berhasil diverifikasi, wajah dikirim ke terminal'
                    : 'Peserta terverifikasi, tapi wajah BELUM masuk terminal: '.($enroll['message'] ?? 'tanpa foto/enroll gagal'),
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

    /**
     * Antrean peserta yang datanya di terminal masih tertinggal dari database:
     * belum pernah terkirim, terakhir gagal, atau profil diubah setelah sinkron terakhir.
     */
    public function sinkronTerminal()
    {
        $identitas = IdentitasHikvision::where('jenis_identitas', 'peserta')->get()->keyBy('peserta_id');
        $antrean = [];

        foreach (PesertaMagang::where('status', 'aktif')->orderByDesc('updated_at')->get() as $p) {
            $foto = $p->foto_profil ?: ($p->wajah->foto_wajah_depan ?? null);
            if (! $foto) {
                continue;
            }
            $ident = $identitas->get($p->peserta_id);
            $alasan = match (true) {
                ! $ident => 'belum pernah terkirim ke terminal',
                $ident->status_sync === 'gagal' => 'pengiriman terakhir gagal',
                $ident->status_sync !== 'berhasil' => 'menunggu pengiriman',
                $ident->synced_at && $ident->synced_at->lt(Carbon::parse(self::SINKRON_TERVERIFIKASI)) => 'dikirim sebelum jalur timpa aktif, wajah lama belum tentu terganti',
                $ident->synced_at && $p->updated_at && $p->updated_at->gt($ident->synced_at) => 'profil diubah setelah sinkron terakhir',
                default => null,
            };
            if (! $alasan) {
                continue;
            }
            $antrean[] = [
                'id' => $p->peserta_id,
                'nama_lengkap' => $p->nama,
                'nim' => $p->nim,
                'employee_no' => $p->employee_no,
                'foto_profil' => $foto,
                'status_sync' => $ident->status_sync ?? 'menunggu',
                'synced_at' => $ident && $ident->synced_at ? $ident->synced_at->toIso8601String() : null,
                'diubah_pada' => $p->updated_at ? $p->updated_at->toIso8601String() : null,
                'alasan' => $alasan,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $antrean,
            'total' => count($antrean),
        ]);
    }

    public function enrollUlang(string $id)
    {
        try {
            $peserta = $this->pesertaService->getPesertaById($id);
            if (! $peserta) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Peserta tidak ditemukan'],
                ], 404);
            }
            if (! $peserta->wajah) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NO_PHOTO', 'message' => 'Belum ada foto wajah, upload wajah dulu'],
                ], 422);
            }
            $res = $this->pesertaService->enrollToTerminal($id);

            return response()->json([
                'success' => (bool) ($res['ok'] ?? false),
                'data' => $res,
                'message' => ($res['ok'] ?? false) ? 'Wajah terkirim ke terminal' : 'Gagal kirim ke terminal: '.($res['message'] ?? 'cek koneksi'),
            ], ($res['ok'] ?? false) ? 200 : 502);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ENROLL_FAILED', 'message' => $e->getMessage()],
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
                'pembimbing_id' => 'nullable|integer|exists:users,id',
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

    public function updateByAdmin(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'nama_lengkap' => 'sometimes|required|string|min:3|max:100',
                'nim' => 'sometimes|required|string|min:5|max:20|unique:peserta_magang,nim,'.$id.',peserta_id',
                'nik' => 'nullable|string|size:16|regex:/^[0-9]+$/|unique:peserta_magang,nik,'.$id.',peserta_id',
                'tempat_lahir' => 'nullable|string|max:100',
                'tanggal_lahir' => 'nullable|date|date_format:Y-m-d|before:today',
                'alamat' => 'nullable|string|max:500',
                'divisi' => 'sometimes|required|string|min:3|max:50',
                'jurusan' => 'nullable|string|max:100',
                'bidang' => 'nullable|string|max:100',
                'universitas' => 'nullable|string|max:150',
                'jenis_kelamin' => 'nullable|in:L,P,LAKI-LAKI,PEREMPUAN,Laki-laki,Perempuan',
                'agama_id' => 'nullable|integer|exists:agama,agama_id',
                'tanggal_mulai' => 'sometimes|required|date|date_format:Y-m-d',
                'tanggal_selesai' => 'nullable|date|date_format:Y-m-d|after_or_equal:tanggal_mulai',
                'email' => 'sometimes|required|email',
                'pembimbing_user_id' => 'nullable|integer|exists:users,id',
                'pembimbing_lembaga' => 'nullable|string|max:100',
            ]);

            $updated = $this->pesertaService->updateByAdmin($id, $validated);

            if (! $updated) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'NOT_FOUND', 'message' => 'Peserta tidak ditemukan'],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data peserta berhasil diperbarui',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'VALIDATION_FAILED', 'message' => $e->getMessage(), 'details' => $e->errors()],
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'UPDATE_FAILED', 'message' => $e->getMessage()],
            ], 500);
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
