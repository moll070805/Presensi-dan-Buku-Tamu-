<?php

use App\Models\Agama;
use App\Models\PesertaMagang;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// HEALTH CHECK
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'API is running from web.php!',
        'timestamp' => now()->toISOString(),
    ]);
});

// TEST
Route::get('/test', function () {
    return response()->json([
        'message' => 'Test route works from web.php!',
    ]);
});

// ============================================
// GATEWAY + ABSENSI (Blade)
// ============================================

// Gateway: pilih Buku Tamu atau Absensi
Route::get('/', function () {
    return view('gateway');
});

// Landing absensi (sesuai spek: header Login Admin, CTA mulai absensi)
Route::get('/absensi', function () {
    return view('absensi.landing');
});

// Login peserta magang
Route::get('/absensi/login', function () {
    return view('absensi.login', ['isAdmin' => false]);
});

// Login admin
Route::get('/login-admin', function () {
    return view('absensi.login', ['isAdmin' => true]);
});

// Lupa Password (4 halaman terpisah)
Route::get('/lupa-password', function () {
    return view('auth.forgot-password');
});

Route::get('/verifikasi-otp', function () {
    return view('auth.verify-otp');
});

Route::get('/atur-password-baru', function () {
    return view('auth.reset-password');
});

Route::get('/password-berhasil', function () {
    return view('auth.reset-success');
});

// Redirect legacy /dashboard/{role} ke dasbor penuh masing-masing
Route::get('/dashboard/{role}', function (string $role) {
    $map = [
        'peserta' => '/peserta/dashboard',
        'admin' => '/admin/dashboard',
        'pembimbing' => '/pembimbing/dashboard',
        'kabid' => '/kabid/dashboard',
        'pengelola' => '/pengelola/dashboard',
    ];
    abort_unless(isset($map[$role]) || $role === 'petugas', 404);

    if ($role === 'petugas') {
        return view('dashboard.placeholder', ['role' => $role]);
    }

    return redirect($map[$role]);
})->where('role', '[a-z]+');

// ============================================
// ADMIN
// ============================================
$adminMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/admin/dashboard', 'icon' => 'home'],
    ['key' => 'users', 'label' => 'Data Pengguna', 'url' => '/admin/users', 'icon' => 'users'],
    ['key' => 'peserta', 'label' => 'Data Peserta Magang', 'url' => '/admin/peserta', 'icon' => 'toga'],
    ['key' => 'perangkat', 'label' => 'Perangkat Hikvision', 'url' => '/admin/perangkat', 'icon' => 'cctv'],
    ['key' => 'presensi', 'label' => 'Presensi', 'url' => '/admin/presensi', 'icon' => 'calendar-check'],
    ['key' => 'riwayat', 'label' => 'Riwayat Presensi', 'url' => '/admin/riwayat', 'icon' => 'log'],
    ['key' => 'log', 'label' => 'Log Aktivitas', 'url' => '/admin/log', 'icon' => 'doc'],
    ['key' => 'laporan', 'label' => 'Laporan', 'url' => '/admin/laporan', 'icon' => 'doc'],
    ['key' => 'pengaturan', 'label' => 'Pengaturan', 'url' => '/admin/pengaturan', 'icon' => 'gear'],
    ['key' => 'profil', 'label' => 'Profil', 'url' => '/admin/profil', 'icon' => 'profile'],
];

foreach ([
    'dashboard' => 'admin.dashboard',
    'peserta' => 'admin.peserta',
    'users' => 'admin.users',
    'perangkat' => 'admin.perangkat',
    'presensi' => 'admin.presensi',
    'riwayat' => 'admin.riwayat',
    'log' => 'admin.log',
    'laporan' => 'admin.laporan',
    'pengaturan' => 'admin.pengaturan',
    'profil' => 'admin.profil',
] as $page => $view) {
    Route::get('/admin/'.$page, function () use ($adminMenu, $page, $view) {
        $data = ['menu' => $adminMenu, 'active' => $page];
        if ($page === 'peserta') {
            try {
                $data['agamaList'] = Agama::orderBy('nama_agama')->get();
                $data['pembimbingList'] = User::where('role', 'pembimbing')->orderBy('username')->get();
                $data['divisiList'] = PesertaMagang::whereNotNull('bidang_magang')
                    ->where('bidang_magang', '<>', '')
                    ->distinct()
                    ->orderBy('bidang_magang')
                    ->pluck('bidang_magang');
            } catch (Throwable $e) {
                $data['agamaList'] = collect();
                $data['pembimbingList'] = collect();
                $data['divisiList'] = collect();
            }
        }

        return view($view, $data);
    });
}

// ============================================
// PEMBIMBING
// ============================================
$pembimbingMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/pembimbing/dashboard', 'icon' => 'home'],
    ['key' => 'binaan', 'label' => 'Peserta Bimbingan', 'url' => '/pembimbing/binaan', 'icon' => 'user'],
    ['key' => 'monitoring', 'label' => 'Monitoring', 'url' => '/pembimbing/monitoring', 'icon' => 'clipboard'],
    ['key' => 'riwayat', 'label' => 'Riwayat Presensi', 'url' => '/pembimbing/riwayat', 'icon' => 'log'],
    ['key' => 'laporan', 'label' => 'Laporan', 'url' => '/pembimbing/laporan', 'icon' => 'doc'],
];

foreach ([
    'dashboard' => 'pembimbing.dashboard',
    'binaan' => 'pembimbing.binaan',
    'monitoring' => 'pembimbing.monitoring',
    'riwayat' => 'pembimbing.riwayat',
    'laporan' => 'pembimbing.laporan',
] as $page => $view) {
    Route::get('/pembimbing/'.$page, function () use ($pembimbingMenu, $page, $view) {
        return view($view, ['menu' => $pembimbingMenu, 'active' => $page]);
    });
}

// ============================================
// KABID
// ============================================
$kabidMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/kabid/dashboard', 'icon' => 'home'],
    ['key' => 'peserta', 'label' => 'Data Peserta Magang', 'url' => '/kabid/peserta', 'icon' => 'user'],
    ['key' => 'presensi', 'label' => 'Presensi', 'url' => '/kabid/rekap', 'icon' => 'clipboard'],
    ['key' => 'status', 'label' => 'Status Kehadiran', 'url' => '/kabid/status', 'icon' => 'check'],
    ['key' => 'laporan', 'label' => 'Laporan', 'url' => '/kabid/laporan', 'icon' => 'doc'],
    ['key' => 'pengaturan', 'label' => 'Pengaturan', 'url' => '/kabid/pengaturan', 'icon' => 'gear'],
    ['key' => 'profil', 'label' => 'Profil', 'url' => '/kabid/profil', 'icon' => 'user'],
];

foreach ([
    'dashboard' => 'kabid.dashboard',
    'rekap' => 'kabid.rekap',
    'monitoring' => 'kabid.monitoring',
    'statistik' => 'kabid.statistik',
    'peserta' => 'kabid.peserta',
    'status' => 'kabid.status',
    'laporan' => 'kabid.laporan',
    'pengaturan' => 'kabid.pengaturan',
    'profil' => 'kabid.profil',
] as $page => $view) {
    Route::get('/kabid/'.$page, function () use ($kabidMenu, $page, $view) {
        return view($view, ['menu' => $kabidMenu, 'active' => $page]);
    });
}

// ============================================
// PENGELOLA
// ============================================
$pengelolaMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/pengelola/dashboard', 'icon' => 'home'],
    ['key' => 'peserta', 'label' => 'Data Peserta Magang', 'url' => '/pengelola/peserta', 'icon' => 'user'],
    ['key' => 'presensi', 'label' => 'Presensi', 'url' => '/pengelola/presensi', 'icon' => 'clipboard'],
    ['key' => 'izin', 'label' => 'Izin', 'url' => '/pengelola/izin', 'icon' => 'doc'],
    ['key' => 'sakit', 'label' => 'Sakit', 'url' => '/pengelola/sakit', 'icon' => 'doc'],
    ['key' => 'alpa', 'label' => 'Alpa', 'url' => '/pengelola/alpa', 'icon' => 'doc'],
    ['key' => 'riwayat', 'label' => 'Riwayat Presensi', 'url' => '/pengelola/riwayat', 'icon' => 'log'],
    ['key' => 'laporan', 'label' => 'Laporan', 'url' => '/pengelola/laporan', 'icon' => 'doc'],
    ['key' => 'pengaturan', 'label' => 'Pengaturan', 'url' => '/pengelola/pengaturan', 'icon' => 'gear'],
    ['key' => 'profil', 'label' => 'Profil', 'url' => '/pengelola/profil', 'icon' => 'user'],
];

foreach ([
    'dashboard' => 'pengelola.dashboard',
    'peserta' => 'pengelola.peserta',
    'presensi' => 'pengelola.presensi',
    'monitoring' => 'pengelola.monitoring',
    'izin' => 'pengelola.status',
    'sakit' => 'pengelola.status',
    'alpa' => 'pengelola.status',
    'riwayat' => 'pengelola.riwayat',
    'laporan' => 'pengelola.laporan',
    'pengaturan' => 'pengelola.pengaturan',
    'profil' => 'pengelola.profil',
] as $page => $view) {
    Route::get('/pengelola/'.$page, function () use ($pengelolaMenu, $page, $view) {
        return view($view, ['menu' => $pengelolaMenu, 'active' => $page]);
    });
}

// ============================================
// PESERTA (Fase 3: guard role di sisi JS via /api/auth/me)
// ============================================
$pesertaMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/peserta/dashboard', 'icon' => 'home'],
    ['key' => 'presensi', 'label' => 'Presensi Mandiri', 'url' => '/peserta/presensi', 'icon' => 'clipboard'],
    ['key' => 'riwayat', 'label' => 'Riwayat Saya', 'url' => '/peserta/riwayat', 'icon' => 'log'],
    ['key' => 'profil', 'label' => 'Profil Saya', 'url' => '/peserta/profil', 'icon' => 'user'],
];

Route::get('/peserta/dashboard', function () use ($pesertaMenu) {
    return view('peserta.dashboard', ['menu' => $pesertaMenu, 'active' => 'dashboard']);
});

Route::get('/peserta/presensi', function () use ($pesertaMenu) {
    return view('peserta.presensi', ['menu' => $pesertaMenu, 'active' => 'presensi']);
});

Route::get('/peserta/riwayat', function () use ($pesertaMenu) {
    return view('peserta.riwayat', ['menu' => $pesertaMenu, 'active' => 'riwayat']);
});

Route::get('/peserta/profil', function () use ($pesertaMenu) {
    return view('peserta.profil', ['menu' => $pesertaMenu, 'active' => 'profil']);
});

// ============================================
// LEGACY STATIC (operator lama, jangan hapus)
// ============================================
Route::get('/operator', function () {
    return response()->file(public_path('operator-dashboard.html'), [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'Permissions-Policy' => 'camera=(self), microphone=()',
    ]);
});

Route::get('/webcam-test', function () {
    return response()->file(public_path('webcam-test.html'), [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'Permissions-Policy' => 'camera=(self), microphone=()',
    ]);
});

Route::get('/registrasi', function () {
    return response()->file(public_path('registrasi-peserta.html'), [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'Permissions-Policy' => 'camera=(self), microphone=()',
    ]);
});

Route::get('/buku-tamu', function () {
    return response()->file(public_path('buku-tamu.html'), [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'Permissions-Policy' => 'camera=(self), microphone=()',
    ]);
});
