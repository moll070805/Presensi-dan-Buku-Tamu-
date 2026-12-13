<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HikvisionEvent;
use App\Models\PesertaMagang;
use App\Models\Presensi;
use App\Models\User;
use App\Repositories\PesertaRepository;
use App\Repositories\UserRepository;
use App\Rules\IndonesianPhone;
use App\Services\PresensiService;
use App\Services\TamuService;
use App\Services\UserAccountNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    protected $users;

    protected $peserta;

    protected $presensi;

    protected $tamu;

    public function __construct(
        UserRepository $users,
        PesertaRepository $peserta,
        PresensiService $presensi,
        TamuService $tamu
    ) {
        $this->users = $users;
        $this->peserta = $peserta;
        $this->presensi = $presensi;
        $this->tamu = $tamu;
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
            return response()->json([
                'success' => true,
                'data' => [
                    'peserta' => $this->peserta->counts(),
                    'presensi_today' => $this->presensi->getTodayStats(),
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

    public function operationalDashboard(Request $request)
    {
        try {
            $today = Carbon::today();
            $tomorrow = $today->copy()->addDay();
            $active = PesertaMagang::query()
                ->where('status', PesertaMagang::STATUS_AKTIF)
                ->where('verified', true)
                ->where(function ($query) use ($today) {
                    $query->whereNull('periode_mulai')->orWhereDate('periode_mulai', '<=', $today);
                })
                ->where(function ($query) use ($today) {
                    $query->whereNull('periode_selesai')->orWhereDate('periode_selesai', '>=', $today);
                });
            $activeIds = (clone $active)->pluck('peserta_id');
            $todayRows = Presensi::query()
                ->whereIn('peserta_id', $activeIds)
                ->where('waktu_in', '>=', $today)
                ->where('waktu_in', '<', $tomorrow)
                ->with('peserta')
                ->orderByDesc('waktu_in')
                ->get();
            $unique = $todayRows->unique('peserta_id');
            $izin = $unique->filter(fn ($row) => str_starts_with((string) $row->catatan, 'IZIN|'))->count();
            $sakit = $unique->filter(fn ($row) => str_starts_with((string) $row->catatan, 'SAKIT|'))->count();
            $hadir = $unique->filter(fn ($row) => in_array($row->status, [Presensi::STATUS_MASUK, Presensi::STATUS_TERLAMBAT, Presensi::STATUS_KELUAR], true) && ! str_contains((string) $row->catatan, '|'))->count();
            $latest = $todayRows->filter(fn ($row) => ! str_contains((string) $row->catatan, '|'))->take(5);
            $trend = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = $today->copy()->subDays($i);
                if ($date->isWeekend()) {
                    continue;
                }
                $rows = Presensi::query()->whereIn('peserta_id', $activeIds)->whereDate('waktu_in', $date)->get();
                $trend[] = [
                    'date' => $date->toDateString(),
                    'label' => $date->translatedFormat('D, d M'),
                    'hadir' => $rows->unique('peserta_id')->filter(fn ($row) => in_array($row->status, [Presensi::STATUS_MASUK, Presensi::STATUS_TERLAMBAT, Presensi::STATUS_KELUAR], true) && ! str_contains((string) $row->catatan, '|'))->count(),
                ];
            }
            $device = HikvisionEvent::query()->latest('occurred_at')->first();
            $total = $active->count();
            $absent = max(0, $total - $hadir - $izin - $sakit);

            return response()->json(['success' => true, 'data' => [
                'date' => $today->toDateString(),
                'total_active' => $total,
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'tanpa_keterangan' => $absent,
                'terlambat' => $unique->where('status', Presensi::STATUS_TERLAMBAT)->count(),
                'attendance_rate' => $total ? round(($hadir / $total) * 100, 1) : 0,
                'trend' => $trend,
                'recent' => $latest->values(),
                'device' => $device ? ['status' => $device->occurred_at && $device->occurred_at->gt(now()->subHours(24)) ? 'online' : 'offline', 'last_sync' => $device->occurred_at, 'logs' => HikvisionEvent::whereDate('occurred_at', $today)->count()] : ['status' => 'unknown', 'last_sync' => null, 'logs' => 0],
            ]]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => ['code' => 'OPERATIONAL_DASHBOARD_FAILED', 'message' => 'Dashboard gagal dimuat.']], 500);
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
                'password' => 'required|string|min:8|max:100|confirmed',
                'role' => 'required|in:admin,petugas,peserta,pembimbing,kabid,pengelola',
                'no_telp' => ['required', 'string', 'max:30', new IndonesianPhone],
                'password_confirmation' => 'required|string',
                'alamat' => 'nullable|string|max:500',
                'is_active' => 'sometimes|boolean',
                'notify_email' => 'sometimes|boolean',
                'notify_whatsapp' => 'sometimes|boolean',
            ]);
            $plainPassword = $validated['password'];
            unset($validated['password_confirmation']);
            $notifyEmail = (bool) ($validated['notify_email'] ?? true);
            $notifyWhatsapp = (bool) ($validated['notify_whatsapp'] ?? true);
            unset($validated['notify_email'], $validated['notify_whatsapp']);
            $user = $this->users->create($validated);
            $notifications = app(UserAccountNotificationService::class)->sendCreated($user, $plainPassword, $notifyEmail, $notifyWhatsapp);

            return response()->json(['success' => true, 'data' => $user, 'notifications' => $notifications, 'message' => 'Pengguna ditambahkan'], 201);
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
                'role' => 'sometimes|in:admin,petugas,peserta,pembimbing,kabid,pengelola',
                'no_telp' => 'nullable|string|max:30',
                'alamat' => 'nullable|string|max:500',
                'is_active' => 'sometimes|boolean',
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

            if ($request->user() && $request->user()->role === User::ROLE_PEMBIMBING && PesertaMagang::hasPembimbingCol()) {
                $binaanIds = $request->user()->pesertaBinaan()->pluck('peserta_id')->all();
                $filters['peserta_ids'] = $binaanIds;
            }

            $result = $this->presensi->getTodayList(
                (int) $request->input('limit', 10),
                (int) $request->input('page', 1),
                $filters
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
