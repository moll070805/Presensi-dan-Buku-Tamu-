<?php

namespace App\Support;

class IdentityId
{
    public const PESERTA = 'MG';

    public const TAMU = 'TM';

    public const PEGAWAI = 'PG';

    public static function normalize(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }

    public static function prefixOf(?string $value): ?string
    {
        $no = self::normalize($value);
        foreach ([self::PESERTA, self::TAMU, self::PEGAWAI] as $prefix) {
            if (str_starts_with($no, $prefix)) {
                return $prefix;
            }
        }

        return null;
    }

    public static function forPeserta(?string $nim, ?string $given = null): ?string
    {
        $given = self::normalize($given);
        if ($given !== '' && str_starts_with($given, self::PESERTA)) {
            return $given;
        }
        $nim = self::normalize($nim);

        return $nim === '' ? null : self::PESERTA.$nim;
    }

    public static function forTamu(?string $nik, ?string $given = null, ?string $fallback = null): string
    {
        $given = self::normalize($given);
        if ($given !== '' && str_starts_with($given, self::TAMU)) {
            return $given;
        }
        $nik = self::normalize($nik);
        if ($nik !== '') {
            return self::TAMU.$nik;
        }

        return self::TAMU.strtoupper($fallback ?: bin2hex(random_bytes(4)));
    }

    public static function forPegawai(?string $nip, int|string|null $id = null, ?string $given = null): ?string
    {
        $given = self::normalize($given);
        if ($given !== '' && str_starts_with($given, self::PEGAWAI)) {
            return $given;
        }
        $nip = self::normalize($nip);
        if ($nip !== '') {
            return self::PEGAWAI.$nip;
        }
        if ($id !== null && $id !== '') {
            return self::PEGAWAI.str_pad((string) $id, 3, '0', STR_PAD_LEFT);
        }

        return null;
    }
}
