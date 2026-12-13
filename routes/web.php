<?php

use App\Http\Controllers\Api\ActivationController;
use App\Http\Controllers\Api\PasswordResetController;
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

// Login operator buku tamu (auth terpisah, guard jwt.tamu — tanpa daftar publik)
Route::get('/login', function () {
    return view('tamu.login');
})->name('login');

Route::get('/lupa-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::get('/verifikasi-otp', function () {
    return view('auth.verify-otp');
})->name('password.verify');

Route::get('/atur-password-baru', function () {
    return view('auth.reset-password');
})->name('password.reset');

Route::get('/password-berhasil', [PasswordResetController::class, 'success'])
    ->middleware('signed')
    ->name('password.success');

// Account Activation Routes
Route::get('/aktivasi-akun', [ActivationController::class, 'show'])->name('activation.show');

Route::post('/aktivasi-akun', [ActivationController::class, 'activate'])->name('activation.activate');

Route::get('/aktivasi-berhasil', function () {
    return view('auth.activation-success');
})->name('activation.success');

Route::get('/aktivasi-tidak-valid', function () {
    return view('auth.activation-invalid');
})->name('activation.invalid');

// Registrasi kunjungan tamu mandiri (publik, ikut kolom Tamu + Kunjungan)
Route::get('/tamu/daftar', function () {
    return view('tamu.daftar');
});

// Dashboard buku tamu (guard token di sisi JS via /api/tamu/auth/me)
$tamuMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/tamu/dashboard', 'icon' => 'home'],
    ['key' => 'data-tamu', 'label' => 'Data Tamu', 'url' => '/tamu/data-tamu', 'icon' => 'users'],
    ['key' => 'proses', 'label' => 'Proses Kunjungan', 'url' => '/tamu/proses', 'icon' => 'clipboard'],
    ['key' => 'riwayat', 'label' => 'Riwayat Kunjungan', 'url' => '/tamu/riwayat', 'icon' => 'log'],
    ['key' => 'kelola', 'label' => 'Kelola Data Kunjungan', 'url' => '/tamu/kelola', 'icon' => 'doc'],
    ['key' => 'monitoring', 'label' => 'Monitoring', 'url' => '/tamu/monitoring', 'icon' => 'cctv'],
    ['key' => 'laporan', 'label' => 'Laporan', 'url' => '/tamu/laporan', 'icon' => 'doc'],
    ['key' => 'pengaturan', 'label' => 'Pengaturan', 'url' => '/tamu/pengaturan', 'icon' => 'gear'],
];

foreach ([
    'dashboard' => 'tamu.dashboard',
    'data-tamu' => 'tamu.data-tamu',
    'proses' => 'tamu.proses',
    'riwayat' => 'tamu.riwayat',
    'kelola' => 'tamu.kelola',
    'monitoring' => 'tamu.monitoring',
    'laporan' => 'tamu.laporan',
    'pengaturan' => 'tamu.pengaturan',
] as $page => $view) {
    Route::get('/tamu/'.$page, function () use ($tamuMenu, $page, $view) {
        return view($view, ['menu' => $tamuMenu, 'active' => $page]);
    });
}

// Login peserta magang
Route::get('/absensi/login', function () {
    return view('absensi.login', ['isAdmin' => false]);
});

// Login admin
Route::get('/login-admin', function () {
    return view('absensi.login', ['isAdmin' => true]);
});

// Redirect legacy /dashboard/{role} ke dasbor penuh masing-masing
Route::get('/dashboard/{role}', function (string $role) {
    $map = [
        'peserta' => '/peserta/dashboard',
        'admin' => '/admin/dashboard',
        'pembimbing' => '/pembimbing/dashboard',
        'kabid' => '/kabid/dashboard',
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
    ['key' => 'pegawai', 'label' => 'Data Pegawai', 'url' => '/admin/pegawai', 'icon' => 'users'],
    ['key' => 'peserta', 'label' => 'Data Peserta Magang', 'url' => '/admin/peserta', 'icon' => 'toga'],
    ['key' => 'perangkat', 'label' => 'Perangkat Hikvision', 'url' => '/admin/perangkat', 'icon' => 'cctv'],
    ['key' => 'presensi', 'label' => 'Presensi', 'url' => '/admin/presensi', 'icon' => 'calendar-check'],
    ['key' => 'riwayat', 'label' => 'Riwayat Presensi', 'url' => '/admin/riwayat', 'icon' => 'log'],
    ['key' => 'log', 'label' => 'Log Aktivitas', 'url' => '/admin/log', 'icon' => 'doc'],
    ['key' => 'laporan', 'label' => 'Rekapitulasi', 'url' => '/admin/laporan', 'icon' => 'doc'],
    ['key' => 'pengaturan', 'label' => 'Pengaturan', 'url' => '/admin/pengaturan', 'icon' => 'gear'],
    ['key' => 'profil', 'label' => 'Profil', 'url' => '/admin/profil', 'icon' => 'profile'],
];

foreach ([
    'dashboard' => 'admin.dashboard',
    'peserta' => 'admin.peserta',
    'pegawai' => 'admin.pegawai',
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
        return view($view, ['menu' => $adminMenu, 'active' => $page]);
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
    ['key' => 'laporan', 'label' => 'Rekapitulasi', 'url' => '/pembimbing/laporan', 'icon' => 'doc'],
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
    ['key' => 'laporan', 'label' => 'Rekapitulasi', 'url' => '/kabid/laporan', 'icon' => 'doc'],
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
// PESERTA (Fase 3: guard role di sisi JS via /api/auth/me)
// ============================================
$pesertaMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/peserta/dashboard', 'icon' => 'home'],
    ['key' => 'riwayat', 'label' => 'Riwayat Saya', 'url' => '/peserta/riwayat', 'icon' => 'log'],
    ['key' => 'profil', 'label' => 'Profil Saya', 'url' => '/peserta/profil', 'icon' => 'user'],
];

Route::get('/peserta/dashboard', function () use ($pesertaMenu) {
    return view('peserta.dashboard', ['menu' => $pesertaMenu, 'active' => 'dashboard']);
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
    return redirect('/buku-tamu-operator', 302);
});

Route::get('/buku-tamu-operator', function () {
    return response()->file(public_path('buku-tamu-operator.html'), [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'Permissions-Policy' => 'camera=(self), microphone=()',
    ]);
});
