<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CameraController;
use App\Http\Controllers\Api\FaceController;
use App\Http\Controllers\Api\HikEventController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PesertaController;
use App\Http\Controllers\Api\PresensiController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SightingController;
use App\Http\Controllers\Api\TamuController;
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
    Route::group(['middleware' => ['role:admin,pembimbing,kabid,pengelola']], function () {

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

        // Presensi (laporan + hari ini)
        Route::get('/admin/presensi/laporan', [PresensiController::class, 'laporan']);
        Route::get('/admin/presensi/today', [AdminController::class, 'presensiToday']);

        // Pengajuan izin/sakit/alpa (reuse tabel presensi kolom catatan "JENIS|Status|keterangan")
        Route::get('/admin/pengajuan/{jenis}', [PresensiController::class, 'pengajuan'])->where('jenis', 'izin|sakit|alpa');
    });

    // ============================================
    // PENGAJUAN TULIS (catat: admin+pengelola, putusan: admin+kabid+pengelola)
    // ============================================
    Route::group(['middleware' => ['role:admin,pengelola']], function () {
        Route::post('/admin/pengajuan', [PresensiController::class, 'catatPengajuan']);
    });

    Route::group(['middleware' => ['role:admin,kabid,pengelola']], function () {
        Route::put('/admin/pengajuan/{id}/putusan', [PresensiController::class, 'putusanPengajuan']);
    });

    Route::group(['middleware' => ['role:admin,pembimbing,kabid,pengelola']], function () {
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
    // ROUTES ADMIN + PENGELOLA (kelola users + assign pembimbing)
    // ============================================
    Route::group(['middleware' => ['role:admin,pengelola']], function () {

        // Users
        Route::get('/admin/users', [AdminController::class, 'users']);
        Route::post('/admin/users', [AdminController::class, 'storeUser']);
        Route::get('/admin/users/{id}', [AdminController::class, 'showUser']);
        Route::put('/admin/users/{id}', [AdminController::class, 'updateUser']);
        Route::put('/admin/users/{id}/status', [AdminController::class, 'setUserStatus']);
        Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser']);

        // Assign pembimbing ke peserta (kolom pembimbing di tabel pengelola)
        Route::put('/admin/peserta/{id}/pembimbing', [PesertaController::class, 'assignPembimbing']);
    });

    // ============================================
    // ROUTES ADMIN ONLY (aksi tulis peserta)
    // ============================================
    Route::group(['middleware' => ['role:admin']], function () {

        // Peserta Admin (tambah/verify/status/delete)
        Route::post('/admin/peserta', [PesertaController::class, 'storeByAdmin']);
        Route::post('/admin/ocr-ktp', [PesertaController::class, 'ocrKtp']);
        Route::put('/admin/peserta/{id}/verify', [PesertaController::class, 'verifyPeserta']);
        Route::put('/admin/peserta/{id}/status', [PesertaController::class, 'updateStatus']);
        Route::post('/admin/peserta/{id}/wajah', [PesertaController::class, 'uploadWajah']);
        Route::delete('/admin/peserta/{id}', [PesertaController::class, 'deletePeserta']);
    });

    // ============================================
    // ROUTES PENGATURAN (read semua peran absensi, tulis admin+pengelola)
    // ============================================
    Route::group(['middleware' => ['role:admin,pembimbing,kabid,pengelola']], function () {
        Route::get('/settings', [SettingController::class, 'index']);
        Route::get('/settings/camera-status', [SettingController::class, 'cameraStatus']);
    });

    Route::group(['middleware' => ['role:admin,pengelola']], function () {
        Route::put('/settings', [SettingController::class, 'update']);
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo']);
    });

    // ============================================
    // FACE RECOGNITION (Internal)
    // ============================================
    Route::post('/face/recognize', [FaceController::class, 'recognize']);
});
