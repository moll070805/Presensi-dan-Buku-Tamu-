<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalisasi nomor HP Indonesia ke format internasional tanpa tanda (628...).
     * Mendukung 081234567890, 6281234567890, +6281234567890, dan variasi spasi/tanda hubung.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $raw = trim($value);
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    /**
     * Format E.164 (+628...) yang dibutuhkan Twilio / standar internasional.
     */
    public static function toE164(?string $value): ?string
    {
        $normalized = self::normalize($value);

        return $normalized === null ? null : '+'.$normalized;
    }

    /**
     * Cek apakah nomor valid (format Indonesia).
     */
    public static function isValid(?string $value): bool
    {
        $normalized = self::normalize($value);
        if ($normalized === null) {
            return false;
        }

        return (bool) preg_match('/^62[1-9][0-9]{7,13}$/', $normalized);
    }

    /**
     * Cek apakah nomor adalah nomor seluler (mulai 08/628).
     */
    public static function isMobile(?string $value): bool
    {
        $normalized = self::normalize($value);
        if ($normalized === null) {
            return false;
        }

        return (bool) preg_match('/^628[1-9][0-9]{6,11}$/', $normalized);
    }

    /**
     * Tampilkan nomor dalam bentuk tersamarkan, contoh: +62 812-****-7890.
     */
    public static function mask(?string $value): string
    {
        $normalized = self::normalize($value);
        if ($normalized === null) {
            return (string) $value;
        }

        $length = strlen($normalized);
        if ($length <= 7) {
            return str_repeat('*', $length);
        }

        $head = substr($normalized, 0, 5);
        $tail = substr($normalized, -4);

        return '+'.$head.str_repeat('*', max(0, $length - 9)).$tail;
    }
}
