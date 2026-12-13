<?php

namespace App\Support;

class LoginRedirect
{
    /**
     * Relative login path for a verified role.
     *
     * admin/kabid/pembimbing/petugas use the shared admin-facing login page;
     * peserta uses the peserta login page. Relative paths keep redirects on
     * the origin the user is currently browsing (localhost or Cloudflare).
     */
    public static function forRole(?string $role): string
    {
        return match ($role) {
            'admin', 'kabid', 'pembimbing', 'petugas' => '/login-admin',
            'peserta' => '/absensi/login',
            default => '/absensi/login',
        };
    }

    public static function labelForRole(?string $role): string
    {
        return match ($role) {
            'admin' => 'Login Administrator',
            'kabid' => 'Login Kepala Bidang',
            'pembimbing' => 'Login Pembimbing',
            'petugas' => 'Login Petugas',
            'peserta' => 'Login Peserta Magang',
            default => 'Login',
        };
    }
}
