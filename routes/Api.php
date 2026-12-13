<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CameraController;
use App\Http\Controllers\Api\FaceController;
use App\Http\Controllers\Api\HariLiburController;
use App\Http\Controllers\Api\HikEventController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PegawaiController;
use App\Http\Controllers\Api\PesertaController;
use App\Http\Controllers\Api\PresensiController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SightingController;
use App\Http\Controllers\Api\TamuController;
use App\Http\Controllers\Api\TamuDashboardController;
use App\Http\Controllers\Api\TamuForgotPasswordController;
use App\Http\Controllers\Api\TamuOperatorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ============================================
// PUBLIC ROUTES (Tidak perlu login)
// ============================================
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'API is running!',
        'timestamp' => now()->toISOString(),
    ]);
});

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

// Password Reset (public, dengan throttle)
Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendOtp'])->middleware('throttle:5,1');
Route::post('/auth/verify-otp', [PasswordResetController::class, 'verifyOtp'])->middleware('throttle:10,1');
Route::post('/auth/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:5,1');
Route::post('/auth/resend-otp', [PasswordResetController::class, 'resendOtp'])->middleware('throttle:3,1');

// OCR KTP publik untuk halaman registrasi (throttle anti-spam, tanpa simpan file)
Route::post('/ocr-ktp-public', [PesertaController::class, 'ocrKtp'])->middleware('throttle:10,1');

// Auth terpisah operator buku tamu (tabel mysql_tamu.tamu_operators, guard jwt.tamu — akun via seeder, tanpa daftar publik)
Route::post('/tamu/auth/login', [TamuOperatorController::class, 'login'])->middleware('throttle:10,1');

// Lupa password operator buku tamu (publik, OTP via email/SMS, throttle anti-spam)
Route::group(['middleware' => ['web']], function () {
    Route::post('/tamu/auth/forgot-password/send', [TamuForgotPasswordController::class, 'sendOtp'])->middleware('throttle:5,1');
    Route::post('/tamu/auth/forgot-password/verify', [TamuForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:10,1');
    Route::post('/tamu/auth/forgot-password/reset', [TamuForgotPasswordController::class, 'resetPassword'])->middleware('throttle:5,1');
});

// Kunjungan mandiri publik (tanpa login, throttle anti-spam)
Route::post('/tamu/kunjungan-publik', [TamuController::class, 'inputKunjunganPublik'])->middleware('throttle:10,1');

// Scan KTP tamu via webcam/upload publik (reuse OcrService mesin V6/legacy, target=tamu)
Route::post('/tamu/ocr-ktp', [TamuController::class, 'ocrKtpTamu'])->middleware('throttle:10,1');

// Listener push event terminal Hikvision (secret via header X-Hik-Secret)
Route::post('/camera/hik-event', [HikEventController::class, 'tap'])->middleware('throttle:120,1');
// Sighting CCTV dari worker Python (secret sama via header X-Hik-Secret)
Route::post('/camera/sighting', [SightingController::class, 'store'])->middleware('throttle:120,1');

// ============================================
// PROTECTED ROUTES (Harus login / JWT)
// ============================================
Route::group(['middleware' => ['jwt.app']], function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [AuthController::class, 'updatePassword']);

    // ============================================
    // ROUTES PESERTA (Role: peserta)
    // ============================================
    Route::group(['middleware' => ['role:peserta']], function () {

        // Profile
        Route::get('/peserta/profile', [PesertaController::class, 'profile']);
        Route::put('/peserta/profile', [PesertaController::class, 'updateProfile']);
        Route::post('/peserta/upload-foto', [PesertaController::class, 'uploadFotoProfile']);

        // Face
        Route::post('/face/register', [FaceController::class, 'registerFace']);
        Route::get('/face/list', [FaceController::class, 'getFaces']);
        Route::delete('/face/{id}', [FaceController::class, 'deleteFace']);
        Route::post('/face/{id}/set-primary', [FaceController::class, 'setPrimary']);

        // Presensi
        Route::post('/presensi/masuk', [PresensiController::class, 'presensiMasuk']);
        Route::post('/presensi/keluar', [PresensiController::class, 'presensiKeluar']);
        Route::get('/presensi/riwayat', [PresensiController::class, 'riwayat']);
        Route::get('/presensi/today', [PresensiController::class, 'today']);
    });

    // ============================================
    // ROUTES BUKU TAMU (Role: petugas, admin)
    // ============================================
    Route::group(['middleware' => ['role:petugas,admin']], function () {

        // Tamu
        Route::post('/tamu', [TamuController::class, 'createTamu']);
        Route::get('/tamu', [TamuController::class, 'listTamu']);
        Route::post('/tamu/{id}/face', [TamuController::class, 'registerFace']);
        Route::get('/tamu/{id}/faces', [TamuController::class, 'listFaces']);
        Route::get('/tamu/{id}', [TamuController::class, 'getTamu']);
        Route::put('/tamu/{id}', [TamuController::class, 'updateTamu']);
        Route::delete('/tamu/{id}', [TamuController::class, 'deleteTamu']);

        // Kunjungan
        Route::post('/kunjungan', [TamuController::class, 'inputKunjungan']);
        Route::get('/kunjungan', [TamuController::class, 'listKunjungan']);
        Route::get('/kunjungan/active-today', [TamuController::class, 'activeToday']);
        Route::get('/kunjungan/laporan', [TamuController::class, 'laporanKunjungan']);
        Route::get('/kunjungan/tamu/{tamu_id}', [TamuController::class, 'riwayatTamu']);
        Route::get('/kunjungan/{id}', [TamuController::class, 'getKunjungan']);
        Route::put('/kunjungan/{id}/keluar', [TamuController::class, 'updateKeluar']);

        // Kamera (Hikvision absen + CCTV tamu, webcam dari browser)
        Route::get('/cameras', [CameraController::class, 'index']);
        Route::get('/cameras/{id}/status', [CameraController::class, 'status']);
        Route::get('/cameras/{id}/snapshot', [CameraController::class, 'snapshot']);
        Route::get('/cameras/{id}/stream', [CameraController::class, 'stream']);
        Route::post('/cameras/{id}/start', [CameraController::class, 'start']);
        Route::post('/cameras/{id}/stop', [CameraController::class, 'stop']);
        Route::post('/cameras/presensi-masuk', [CameraController::class, 'presensiMasukCamera']);
    });

    // ============================================
    // ROUTES ADMIN + PERAN ABSENSI (read presensi/peserta)
    // ============================================
    Route::group(['middleware' => ['role:admin,pembimbing,kabid']], function () {

        // Dashboard bersama (ringkasan peserta + presensi hari ini)
        Route::get('/admin/dashboard', [AdminController::class, 'dashboard']);

        // Peserta (list + filter pembimbing/bidang di query string)
        Route::get('/admin/peserta', [PesertaController::class, 'listPeserta']);
        // Detail peserta (NIK tampil mask kecuali ?reveal_nik=1 oleh admin)
        Route::get('/admin/peserta/{id}', [PesertaController::class, 'detail']);
        // Status mesin OCR (badge hijau/merah di UI scan KTP)
        Route::get('/admin/ocr-status', [PesertaController::class, 'ocrStatus']);
        // Master referensi untuk form tambah peserta (dropdown agama + pembimbing dinas)
        Route::get('/referensi/agama', [PesertaController::class, 'referensiAgama']);
        Route::get('/referensi/pembimbing-dinas', [PesertaController::class, 'referensiPembimbingDinas']);
        Route::get('/referensi/pembimbing', [PesertaController::class, 'referensiPembimbing']);
        Route::get('/referensi/pegawai', [PesertaController::class, 'referensiPegawai']);

        // Presensi (laporan + hari ini)
        Route::get('/admin/presensi/laporan', [PresensiController::class, 'laporan']);
        Route::get('/admin/presensi/laporan/pdf', [PresensiController::class, 'laporanPdf']);
        Route::get('/admin/presensi/today', [AdminController::class, 'presensiToday']);

        // Pengajuan izin/sakit/alpa (reuse tabel presensi kolom catatan "JENIS|Status|keterangan")
        Route::get('/admin/pengajuan/{jenis}', [PresensiController::class, 'pengajuan'])->where('jenis', 'izin|sakit|alpa');
    });

    // ============================================
    // PENGAJUAN TULIS (catat: admin+pembimbing, putusan: admin+kabid+pembimbing)
    // ============================================
    Route::group(['middleware' => ['role:admin,pembimbing']], function () {
        Route::post('/admin/pengajuan', [PresensiController::class, 'catatPengajuan']);
    });

    Route::group(['middleware' => ['role:admin,pembimbing,kabid']], function () {
        Route::put('/admin/pengajuan/{id}/putusan', [PresensiController::class, 'putusanPengajuan']);
        Route::delete('/admin/pengajuan/{id}', [PresensiController::class, 'hapusPengajuan']);
        Route::put('/admin/presensi/{id}/status', [PresensiController::class, 'editStatus']);
    });

    Route::group(['middleware' => ['role:admin,pembimbing,kabid']], function () {
        // Kunjungan hari ini (konteks operasional)
        Route::get('/admin/kunjungan/today', [AdminController::class, 'kunjunganToday']);

        // Tamu laporan (konteks operasional)
        Route::get('/admin/tamu/laporan', [TamuController::class, 'laporanKunjungan']);

        // Monitoring CCTV: sightings + alerts (event + unknown + luar jam kerja)
        Route::get('/admin/sightings', [SightingController::class, 'index']);
        Route::get('/admin/alerts', [SightingController::class, 'alerts']);
        Route::put('/admin/alerts/{id}/read', [SightingController::class, 'readAlert']);
    });

    // ============================================
    // ROUTES ADMIN (kelola users + assign pembimbing)
    // ============================================
    Route::group(['middleware' => ['role:admin']], function () {

        // Users
        Route::get('/admin/users', [AdminController::class, 'users']);
        Route::post('/admin/users', [AdminController::class, 'storeUser']);
        Route::get('/admin/users/{id}', [AdminController::class, 'showUser']);
        Route::put('/admin/users/{id}', [AdminController::class, 'updateUser']);
        Route::put('/admin/users/{id}/status', [AdminController::class, 'setUserStatus']);
        Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser']);
        // Assign pembimbing ke peserta
        Route::put('/admin/peserta/{id}/pembimbing', [PesertaController::class, 'assignPembimbing']);
    });

    // ============================================
    // ROUTES ADMIN ONLY (pegawai + aksi tulis peserta)
    // ============================================
    Route::group(['middleware' => ['role:admin']], function () {
        Route::get('/admin/pegawai/references', [PegawaiController::class, 'references']);
        Route::get('/admin/pegawai', [PegawaiController::class, 'index']);
        Route::post('/admin/pegawai', [PegawaiController::class, 'store']);
        Route::put('/admin/pegawai/{id}', [PegawaiController::class, 'update']);
        Route::delete('/admin/pegawai/{id}', [PegawaiController::class, 'destroy']);
        Route::post('/admin/pegawai/{id}/enroll', [PegawaiController::class, 'enroll']);

        // Peserta Admin (tambah/verify/status/delete)
        Route::post('/admin/peserta', [PesertaController::class, 'storeByAdmin']);
        Route::put('/admin/peserta/{id}', [PesertaController::class, 'updateByAdmin']);
        Route::post('/admin/ocr-ktp', [PesertaController::class, 'ocrKtp']);
        Route::put('/admin/peserta/{id}/verify', [PesertaController::class, 'verifyPeserta']);
        Route::post('/admin/peserta/{id}/enroll', [PesertaController::class, 'enrollUlang']);
        Route::get('/admin/sinkron-terminal', [PesertaController::class, 'sinkronTerminal']);
        Route::put('/admin/peserta/{id}/status', [PesertaController::class, 'updateStatus']);
        Route::post('/admin/peserta/{id}/wajah', [PesertaController::class, 'uploadWajah']);
        Route::delete('/admin/peserta/{id}', [PesertaController::class, 'deletePeserta']);
    });

    // ============================================
    // ROUTES PENGATURAN (read semua peran absensi, tulis admin)
    // ============================================
    Route::group(['middleware' => ['role:admin,pembimbing,kabid']], function () {
        Route::get('/settings', [SettingController::class, 'index']);
        Route::get('/settings/camera-status', [SettingController::class, 'cameraStatus']);
        Route::get('/settings/reminder', [SettingController::class, 'reminder']);
    });

    Route::group(['middleware' => ['role:admin']], function () {
        Route::get('/holidays', [HariLiburController::class, 'index']);
        Route::post('/holidays', [HariLiburController::class, 'store']);
        Route::put('/holidays/{id}', [HariLiburController::class, 'update']);
        Route::delete('/holidays/{id}', [HariLiburController::class, 'destroy']);
    });

    Route::group(['middleware' => ['role:admin']], function () {
        Route::put('/settings', [SettingController::class, 'update']);
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo']);
        Route::get('/settings/backup/download', [SettingController::class, 'downloadBackup']);
    });

    // ============================================
    // FACE RECOGNITION (Internal)
    // ============================================
    Route::post('/face/recognize', [FaceController::class, 'recognize']);
});

// ============================================
// ROUTES OPERATOR BUKU TAMU (guard jwt.tamu terpisah, di luar jwt.app)
// ============================================
Route::group(['middleware' => ['jwt.tamu']], function () {
    Route::post('/tamu/auth/logout', [TamuOperatorController::class, 'logout']);
    Route::get('/tamu/auth/me', [TamuOperatorController::class, 'me']);
    Route::put('/tamu/auth/profile', [TamuOperatorController::class, 'updateProfile']);
    Route::put('/tamu/auth/password', [TamuOperatorController::class, 'updatePassword']);

    // Dashboard ringkas (statistik + kunjungan hari ini + kamera)
    Route::get('/tamu/dashboard/stats', [TamuDashboardController::class, 'stats']);
    Route::get('/tamu/dashboard/today', [TamuDashboardController::class, 'today']);
    Route::get('/tamu/dashboard/cameras', [TamuDashboardController::class, 'cameras']);

    // Kelola tamu + kunjungan (reuse TamuService)
    Route::post('/tamu/operator/tamu', [TamuController::class, 'createTamu']);
    Route::get('/tamu/operator/tamu', [TamuController::class, 'listTamu']);
    Route::post('/tamu/operator/tamu/{id}/face', [TamuController::class, 'registerFace']);
    Route::get('/tamu/operator/tamu/{id}/faces', [TamuController::class, 'listFaces']);
    Route::get('/tamu/operator/tamu/{id}', [TamuController::class, 'getTamu']);
    Route::put('/tamu/operator/tamu/{id}', [TamuController::class, 'updateTamu']);
    Route::delete('/tamu/operator/tamu/{id}', [TamuController::class, 'deleteTamu']);

    Route::post('/tamu/operator/kunjungan', [TamuController::class, 'inputKunjungan']);
    Route::get('/tamu/operator/kunjungan', [TamuController::class, 'listKunjungan']);
    Route::get('/tamu/operator/kunjungan/active-today', [TamuController::class, 'activeToday']);
    Route::get('/tamu/operator/kunjungan/laporan', [TamuController::class, 'laporanKunjungan']);
    Route::get('/tamu/operator/kunjungan/tamu/{tamu_id}', [TamuController::class, 'riwayatTamu']);
    Route::get('/tamu/operator/kunjungan/{id}', [TamuController::class, 'getKunjungan']);
    Route::put('/tamu/operator/kunjungan/{id}/keluar', [TamuController::class, 'updateKeluar']);

    // Kamera operator (status/snapshot/start/stop reuse CameraController)
    Route::get('/tamu/operator/cameras', [CameraController::class, 'index']);
    Route::get('/tamu/operator/cameras/{id}/status', [CameraController::class, 'status']);
    Route::get('/tamu/operator/cameras/{id}/snapshot', [CameraController::class, 'snapshot']);
    Route::post('/tamu/operator/cameras/{id}/start', [CameraController::class, 'start']);
    Route::post('/tamu/operator/cameras/{id}/stop', [CameraController::class, 'stop']);
});
