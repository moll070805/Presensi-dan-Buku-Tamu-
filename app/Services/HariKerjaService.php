<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\Carbon;

class HariKerjaService
{
    public function isLibur($date = null): bool
    {
        $date = $date instanceof Carbon ? $date->copy()->setTimezone('Asia/Jakarta') : Carbon::parse($date ?: 'now', 'Asia/Jakarta');

        return $date->isWeekend() || HariLibur::whereDate('tanggal', $date->toDateString())->where('is_active', true)->exists();
    }

    public function alasan($date = null): ?string
    {
        $date = $date instanceof Carbon ? $date->copy()->setTimezone('Asia/Jakarta') : Carbon::parse($date ?: 'now', 'Asia/Jakarta');
        if ($date->isWeekend()) {
            return 'Kantor libur pada Sabtu dan Minggu';
        }
        $holiday = HariLibur::whereDate('tanggal', $date->toDateString())->where('is_active', true)->first();

        return $holiday ? $holiday->nama : null;
    }
}
