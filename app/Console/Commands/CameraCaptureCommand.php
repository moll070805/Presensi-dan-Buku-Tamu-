<?php

namespace App\Console\Commands;

use App\Services\CameraService;
use Illuminate\Console\Command;

class CameraCaptureCommand extends Command
{
    protected $signature = 'camera:capture {id=absen} {--once : ambil satu frame lalu berhenti} {--interval=3 : jeda detik antar frame}';

    protected $description = 'Capture frame RTSP kamera terus-menerus ke cache lokal';

    public function handle(CameraService $cameras): int
    {
        $id = $this->argument('id');

        if ($this->option('once')) {
            try {
                $snap = $cameras->refreshCache($id);
                $this->info('OK '.strlen($snap['contents']).' bytes');

                return 0;
            } catch (\Exception $e) {
                $this->error($e->getMessage());

                return 1;
            }
        }

        $interval = max(1, (int) $this->option('interval'));
        $this->info('Capture '.$id.' tiap '.$interval.' dtk. Ctrl+C untuk berhenti.');

        while (true) {
            try {
                $snap = $cameras->refreshCache($id);
                $this->info(date('H:i:s').' OK '.strlen($snap['contents']).' bytes');
            } catch (\Exception $e) {
                $this->error(date('H:i:s').' '.$e->getMessage());
            }

            sleep($interval);
        }
    }
}
