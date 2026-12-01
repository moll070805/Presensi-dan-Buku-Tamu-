<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    public function test_gateway_offers_both_systems(): void
    {
        $response = $this->get('/');

        $response->assertSee('Presensi Peserta Magang');
        $response->assertSee('Buku Tamu Digital');
        $response->assertSee('Selamat Datang di');
        $response->assertSee('DINAS KOMUNIKASI, INFORMATIKA DAN PERSANDIAN');
    }

    public function test_buku_tamu_isolated_and_petugas_placeholder(): void
    {
        $html = file_get_contents(public_path('buku-tamu-operator.html'));
        $this->assertStringNotContainsString('/api/presensi', $html);
        $this->assertStringNotContainsString('/peserta/', $html);

        $this->get('/buku-tamu')->assertRedirect('/buku-tamu-operator');
        $this->get('/buku-tamu-operator')->assertOk();
        $this->get('/')->assertSee('/login')->assertSee('/absensi');
        $this->get('/dashboard/petugas')->assertOk()->assertSee('Buka Buku Tamu');
    }

    public function test_absensi_landing_and_login_pages_render(): void
    {
        $this->get('/absensi/login')->assertOk()->assertSee('Login Peserta Magang');
        $this->get('/login-admin')->assertOk()->assertSee('Login Admin');
    }

    public function test_tamu_portal_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('LOGIN BUKU TAMU')->assertDontSee('daftar-operator');
        $this->get('/daftar-operator')->assertNotFound();
        $this->get('/tamu/daftar')->assertOk()->assertSee('REGISTRASI KUNJUNGAN')->assertSee('ktp-video')->assertSee('wajah-video')->assertSee('wajah-file-depan');
        $this->get('/tamu/dashboard')->assertOk()->assertSee('Dashboard Buku Tamu')->assertSee('Monitoring kamera')->assertSee('Tamu terbaru');
        $this->get('/tamu/data-tamu')->assertOk()->assertSee('Data Tamu')->assertSee('Foto Wajah');
        $this->get('/tamu/proses')->assertOk()->assertSee('Proses Kunjungan');
        $this->get('/tamu/riwayat')->assertOk()->assertSee('Riwayat Kunjungan');
        $this->get('/tamu/kelola')->assertOk()->assertSee('Kelola Data Kunjungan');
        $this->get('/tamu/monitoring')->assertOk()->assertSee('Monitoring');
        $this->get('/tamu/laporan')->assertOk()->assertSee('Laporan');
        $this->get('/tamu/pengaturan')->assertOk()->assertSee('Profil Operator');
    }

    public function test_role_dashboards_render_and_unknown_role_404(): void
    {
        $this->get('/dashboard/peserta')->assertRedirect('/peserta/dashboard');
        $this->get('/dashboard/admin')->assertRedirect('/admin/dashboard');
        $this->get('/dashboard/pembimbing')->assertRedirect('/pembimbing/dashboard');
        $this->get('/dashboard/kabid')->assertRedirect('/kabid/dashboard');
        $this->get('/dashboard/petugas')->assertOk();

        $this->get('/dashboard/unknown')->assertNotFound();
    }

    public function test_staff_dashboards_render(): void
    {
        $this->get('/admin/dashboard')->assertOk()->assertSee('Selamat Datang,')->assertSee('Rekap Kehadiran 7 Hari Terakhir');
        $this->get('/admin/peserta')->assertOk()->assertSee('Data Peserta Magang');
        $this->get('/admin/users')->assertOk()->assertSee('Manajemen Data Pengguna');
        $this->get('/admin/perangkat')->assertOk()->assertSee('Perangkat Hikvision');
        $this->get('/admin/presensi')->assertOk()->assertSee('Check-in');
        $this->get('/admin/log')->assertOk()->assertSee('Log Aktivitas');
        $this->get('/admin/pengajuan')->assertOk()->assertSee('Pengajuan');
        $this->get('/admin/riwayat')->assertOk()->assertSee('Riwayat Presensi');
        $this->get('/admin/laporan')->assertOk()->assertSee('Cetak PDF');
        $this->get('/admin/pengaturan')->assertOk()->assertSee('Hikvision');
        $this->get('/admin/profil')->assertOk()->assertSee('Profil');

        $this->get('/pembimbing/dashboard')->assertOk()->assertSee('Total Binaan');
        $this->get('/pembimbing/binaan')->assertOk()->assertSee('Peserta Bimbingan');
        $this->get('/pembimbing/monitoring')->assertOk()->assertSee('Monitoring Presensi');
        $this->get('/pembimbing/riwayat')->assertOk()->assertSee('Riwayat Presensi');
        $this->get('/pembimbing/laporan')->assertOk()->assertSee('Cetak Laporan');

        $this->get('/kabid/dashboard')->assertOk()->assertSee('Total Peserta Terdaftar');
        $this->get('/kabid/rekap')->assertOk()->assertSee('Rekap Presensi');
        $this->get('/kabid/monitoring')->assertOk()->assertSee('Muat Ulang');
        $this->get('/kabid/statistik')->assertOk()->assertSee('Dasbor Analitik');
        $this->get('/kabid/pengajuan')->assertOk()->assertSee('Pengajuan');
        $this->get('/kabid/laporan')->assertOk()->assertSee('Export PDF');
        $this->get('/kabid/status')->assertOk()->assertSee('Status Kehadiran');
        $this->get('/kabid/peserta')->assertOk()->assertSee('Data Peserta Magang');
        $this->get('/kabid/profil')->assertOk()->assertSee('Profil');
    }

    public function test_peserta_pages_render_with_sidebar_menu(): void
    {
        $this->get('/peserta/dashboard')->assertOk()->assertSee('Selamat Datang');
        $this->get('/peserta/presensi')->assertNotFound();
        $this->get('/peserta/riwayat')->assertOk()->assertSee('Riwayat Saya');
        $this->get('/peserta/profil')->assertOk()->assertSee('Profil Saya');
    }
}
