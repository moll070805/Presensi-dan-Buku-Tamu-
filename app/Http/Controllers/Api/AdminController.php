<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PesertaMagang;
use App\Models\User;
use App\Repositories\PesertaRepository;
use App\Repositories\UserRepository;
use App\Services\KabidBidangResolver;
use App\Services\PresensiService;
use App\Services\TamuService;
use App\Services\UserAccountNotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    protected $users;

    protected $peserta;

    protected $presensi;

    protected $tamu;

    protected $accountNotification;

    protected $kabidBidangResolver;

    public function __construct(
        UserRepository $users,
        PesertaRepository $peserta,
        PresensiService $presensi,
        TamuService $tamu,
        UserAccountNotificationService $accountNotification,
        KabidBidangResolver $kabidBidangResolver
    ) {
        $this->users = $users;
        $this->peserta = $peserta;
        $this->presensi = $presensi;
        $this->tamu = $tamu;
        $this->accountNotification = $accountNotification;
        $this->kabidBidangResolver = $kabidBidangResolver;
    }

    protected function paginated($paginator)
    {
        return [
            'success' => true,
            'data' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    public function dashboard()
    {
        try {
            $user = request()->user();

            return response()->json([
                'success' => true,
                'data' => [
                    'peserta' => $this->peserta->counts(),
                    'presensi_today' => $this->presensi->getTodayStats($user),
                    'kunjungan_today' => $this->tamu->getTodayStats(),
                    'users_total' => User::count(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'DASHBOARD_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function users(Request $request)
    {
        try {
            $result = $this->users->paginate(
                (int) $request->input('limit', 10),
                (int) $request->input('page', 1),
                $request->only(['role', 'is_active', 'search'])
            );

            return response()->json($this->paginated($result));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'LIST_USERS_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function showUser(string $id)
    {
        $user = $this->users->findById($id);
        if (! $user) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'User tidak ditemukan'],
            ], 404);
        }

        return response()->json(['success' => true, 'data' => $user]);
    }

    public function storeUser(Request $request)
    {
        try {
            $validated = $request->validate([
                'username' => 'required|string|min:3|max:50|unique:users,username',
                'nama_lengkap' => 'nullable|string|max:150',
                'email' => 'nullable|email|max:100|unique:users,email',
                'password' => 'required|string|min:6|max:100',
                'role' => 'required|in:admin,pembimbing,kabid',
                'no_telp' => 'nullable|string|max:30',
                'alamat' => 'nullable|string|max:500',
                'is_active' => 'sometimes|boolean',
                'pegawai_id' => 'nullable|integer|exists:pegawai,pegawai_id',
                'notify_email' => 'sometimes|boolean',
                'notify_whatsapp' => 'sometimes|boolean',
            ]);
            $plainPassword = $validated['password'];
            $notifyEmail = $request->boolean('notify_email', true);
            $notifyWhatsapp = $request->boolean('notify_whatsapp', true);
            unset($validated['notify_email'], $validated['notify_whatsapp']);
            $user = $this->users->create($validated);
            $notifications = app(UserAccountNotificationService::class)->sendCreated($user, $plainPassword, $notifyEmail, $notifyWhatsapp);

            return response()->json(['success' => true, 'data' => $user, 'message' => 'Pengguna ditambahkan', 'notifications' => $notifications], 201);
        } catch (\Exception $e) {
            $code = $e instanceof ValidationException ? 422 : 500;

            return response()->json([
                'success' => false,
                'error' => ['code' => 'CREATE_USER_FAILED', 'message' => $e->getMessage()],
            ], $code);
        }
    }

    public function updateUser(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'username' => 'sometimes|string|min:3|max:50|unique:users,username,'.$id.',id',
                'nama_lengkap' => 'nullable|string|max:150',
                'email' => 'nullable|email|max:100|unique:users,email,'.$id.',id',
                'password' => 'sometimes|nullable|string|min:6|max:100',
                'role' => 'sometimes|in:admin,pembimbing,kabid',
                'no_telp' => 'nullable|string|max:30',
                'alamat' => 'nullable|string|max:500',
                'is_active' => 'sometimes|boolean',
                'pegawai_id' => 'nullable|integer|exists:pegawai,pegawai_id',
            ]);
            if (array_key_exists('password', $validated) && empty($validated['password'])) {
                unset($validated['password']);
            }
            if (! $this->users->update($id, $validated)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'User tidak ditemukan'],
                ], 404);
            }

            return response()->json(['success' => true, 'data' => $this->users->findById($id), 'message' => 'Pengguna diperbarui']);
        } catch (\Exception $e) {
            $code = $e instanceof ValidationException ? 422 : 500;

            return response()->json([
                'success' => false,
                'error' => ['code' => 'UPDATE_USER_FAILED', 'message' => $e->getMessage()],
            ], $code);
        }
    }

    public function deleteUser(string $id)
    {
        if ($id === (string) request()->user()?->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'SELF_DELETE', 'message' => 'Tidak dapat menghapus akun sendiri'],
            ], 422);
        }
        if (! $this->users->delete($id)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'User tidak ditemukan'],
            ], 404);
        }

        return response()->json(['success' => true, 'message' => 'Pengguna dihapus']);
    }

    public function setUserStatus(Request $request, string $id)
    {
        try {
            $validated = $request->validate([
                'is_active' => 'required|boolean',
            ]);

            if (! $this->users->setActive($id, (bool) $validated['is_active'])) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'User tidak ditemukan'],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => $validated['is_active'] ? 'User diaktifkan' : 'User dinonaktifkan',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'UPDATE_USER_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function presensiToday(Request $request)
    {
        try {
            $filters = $request->only(['status']);
            $user = $request->user();

            if ($user && $user->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                $binaanIds = $user->pesertaBinaan()->pluck('peserta_id')->all();
                $filters['peserta_ids'] = $binaanIds;
            }

            $result = $this->presensi->getTodayList(
                (int) $request->input('limit', 10),
                (int) $request->input('page', 1),
                $filters,
                $user
            );

            return response()->json($this->paginated($result));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'PRESENSI_TODAY_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function kunjunganToday(Request $request)
    {
        try {
            $result = $this->tamu->getTodayList(
                (int) $request->input('limit', 10),
                (int) $request->input('page', 1)
            );

            return response()->json($this->paginated($result));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'KUNJUNGAN_TODAY_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }
}
