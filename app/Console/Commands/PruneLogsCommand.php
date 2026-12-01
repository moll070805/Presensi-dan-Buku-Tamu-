<?php

namespace App\Console\Commands;

use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneLogsCommand extends Command
{
    protected $signature = 'logs:prune';

    protected $description = 'Hapus hikvision_events lebih tua dari app.log_retention_days';

    public function handle(SettingService $settings): int
    {
        $days = max(7, (int) $settings->get('app.log_retention_days', '90'));
        $cut = Carbon::now()->subDays($days);
        $n = 0;
        try {
            $n = DB::table('hikvision_events')->where('occurred_at', '<', $cut)->delete();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return 1;
        }
        $this->info("Dihapus {$n} baris sebelum {$cut->format('Y-m-d')}");

        return 0;
    }
}
