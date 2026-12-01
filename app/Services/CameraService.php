<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class CameraService
{
    public function list(): array
    {
        return array_values(array_map(function ($cam) {
            return $this->publicInfo($cam);
        }, config('cameras')));
    }

    public function find(string $id): ?array
    {
        $cam = config("cameras.{$id}");

        return $cam ? array_merge(['id' => $id], $cam) : null;
    }

    public function publicInfo(array $cam): array
    {
        return [
            'id' => $cam['id'],
            'label' => $cam['label'],
            'type' => $cam['type'],
            'purpose' => $cam['purpose'],
            'configured' => ! empty($cam['snapshot_url']) || ! empty($cam['rtsp_url']) || $cam['type'] === 'webcam',
            'stream_url' => $cam['stream_url'] ?? '',
            'live' => $this->isLive($cam['id'] ?? ''),
        ];
    }

    public function startCamera(string $id): array
    {
        $cam = $this->find($id);

        if (! $cam) {
            throw new \Exception('Kamera tidak ditemukan', 404);
        }

        if (($cam['type'] ?? '') === 'webcam') {
            throw new \Exception('Webcam dinyalakan dari browser, bukan server', 422);
        }

        if (empty($cam['rtsp_url']) && empty($cam['snapshot_url'])) {
            throw new \Exception('Kamera '.$cam['label'].' belum dikonfigurasi (.env HIK_*)', 422);
        }

        $dir = storage_path('app/cameras');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        @file_put_contents($dir.'/'.$id.'.live', (string) time());

        return array_merge(['live' => true], $this->frameMeta($id));
    }

    public function stopCamera(string $id): array
    {
        $cam = $this->find($id);

        if (! $cam) {
            throw new \Exception('Kamera tidak ditemukan', 404);
        }

        @unlink(storage_path('app/cameras/'.$id.'.live'));
        @unlink(storage_path('app/cameras/'.$id.'.kick'));

        return array_merge(['live' => false], $this->frameMeta($id));
    }

    public function isLive(string $id): bool
    {
        return is_file(storage_path('app/cameras/'.$id.'.live'));
    }

    public function fetchSnapshot(string $id): array
    {
        $cam = $this->find($id);

        if (! $cam) {
            throw new \Exception('Kamera tidak ditemukan', 404);
        }

        if ($cam['type'] === 'webcam') {
            throw new \Exception('Webcam diambil dari browser, bukan server', 422);
        }

        if (! empty($cam['rtsp_url'])) {
            return $this->fetchRtspFrame($cam, false);
        }

        if (empty($cam['snapshot_url'])) {
            throw new \Exception('Snapshot URL kamera '.$cam['label'].' belum dikonfigurasi (.env HIK_*)', 422);
        }

        $req = Http::timeout($cam['timeout'] ?: 8)->accept('image/*');

        if (! empty($cam['username'])) {
            $req = $req->withDigestAuth($cam['username'], $cam['password'] ?? '');
        }

        $res = $req->get($cam['snapshot_url']);

        if (! $res->successful()) {
            throw new \Exception('Gagal mengambil snapshot '.$cam['label'].': HTTP '.$res->status(), 502);
        }

        $body = $res->body();

        if (strlen($body) < 1024) {
            throw new \Exception('Snapshot '.$cam['label'].' tidak valid (respon terlalu kecil)', 502);
        }

        $contentType = $res->header('Content-Type', 'image/jpeg');

        return ['contents' => $body, 'content_type' => $contentType, 'stale' => false];
    }

    public function refreshCache(string $id): array
    {
        $cam = $this->find($id);

        if (! $cam) {
            throw new \Exception('Kamera tidak ditemukan', 404);
        }

        if (empty($cam['rtsp_url'])) {
            throw new \Exception('Kamera '.$cam['label'].' bukan RTSP', 422);
        }

        return $this->fetchRtspFrame($cam, true);
    }

    public function frameMeta(string $id): array
    {
        $path = storage_path('app/cameras/'.$id.'.jpg');

        $meta = ['live' => $this->isLive($id)];

        if (! is_file($path) || filesize($path) < 1024) {
            return array_merge($meta, ['cached' => false, 'age' => null, 'time' => null]);
        }

        $mtime = filemtime($path);

        return array_merge($meta, ['cached' => true, 'age' => time() - $mtime, 'time' => date('Y-m-d H:i:s', $mtime)]);
    }

    public function mjpegCommand(string $id): array
    {
        $cam = $this->find($id);

        if (! $cam) {
            throw new \Exception('Kamera tidak ditemukan', 404);
        }

        if (($cam['type'] ?? '') === 'webcam') {
            throw new \Exception('Webcam diambil dari browser, bukan server', 422);
        }

        if (empty($cam['rtsp_url'])) {
            throw new \Exception('Kamera '.$cam['label'].' tidak punya RTSP URL (.env HIK_ABSEN_RTSP_URL)', 422);
        }

        return [$this->ffmpegBin(), '-hide_banner', '-loglevel', 'error',
            '-rtsp_transport', 'tcp', '-timeout', '8000000',
            '-i', $this->rtspUrl($cam),
            '-f', 'mjpeg', '-q:v', '3', '-r', '8', '-an', '-'];
    }

    protected function fetchRtspFrame(array $cam, bool $force): array
    {
        $id = $cam['id'] ?? 'absen';
        $cacheDir = storage_path('app/cameras');
        if (! is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        $cache = $cacheDir.'/'.$id.'.jpg';
        $lockFile = $cacheDir.'/'.$id.'.lock';

        if (! $force) {
            if (is_file($cache) && filesize($cache) > 1024) {
                $age = time() - filemtime($cache);
                if ($age >= 3) {
                    $this->kickBackgroundRefresh($id);
                }

                return ['contents' => file_get_contents($cache), 'content_type' => 'image/jpeg', 'stale' => $age >= 3, 'age' => $age];
            }

            $this->kickBackgroundRefresh($id);
            throw new \Exception('Kamera '.$cam['label'].' sedang dinyalakan, coba lagi 3 detik', 503);
        }

        $lock = fopen($lockFile, 'c');
        if ($lock && ! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            if (is_file($cache) && filesize($cache) > 1024) {
                return ['contents' => file_get_contents($cache), 'content_type' => 'image/jpeg', 'stale' => true];
            }
            throw new \Exception('Kamera '.$cam['label'].' sibuk, coba lagi 2 detik', 503);
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'cam_');
        @unlink($tmpBase);
        $tmp = $tmpBase.'.jpg';
        $timeout = ($cam['timeout'] ?: 8) + 5;

        $process = new Process([
            $this->ffmpegBin(), '-hide_banner', '-loglevel', 'error',
            '-y', '-rtsp_transport', 'tcp', '-timeout', '8000000',
            '-i', $this->rtspUrl($cam), '-frames:v', '1', '-q:v', '3', '-an', $tmp,
        ]);
        $process->setTimeout($timeout);

        try {
            $process->mustRun();
        } catch (\Exception $e) {
            @unlink($tmp);
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
            if (is_file($cache) && filesize($cache) > 1024) {
                return ['contents' => file_get_contents($cache), 'content_type' => 'image/jpeg', 'stale' => true];
            }
            $detail = $this->ffmpegDetail($process);
            throw new \Exception('Kamera '.$cam['label'].' tidak merespon'.($detail ? ' ('.$detail.')' : '').'. Cek kabel LAN, IP kamera & daemon capture.', 502);
        }

        if (! is_file($tmp) || filesize($tmp) < 1024) {
            @unlink($tmp);
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
            if (is_file($cache) && filesize($cache) > 1024) {
                return ['contents' => file_get_contents($cache), 'content_type' => 'image/jpeg', 'stale' => true];
            }
            throw new \Exception('Frame '.$cam['label'].' tidak valid (gambar kosong)', 502);
        }

        $body = file_get_contents($tmp);
        @unlink($tmp);
        file_put_contents($cache, $body);

        if ($lock) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return ['contents' => $body, 'content_type' => 'image/jpeg', 'stale' => false, 'age' => 0];
    }

    protected function kickBackgroundRefresh(string $id): void
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return;
        }

        $marker = storage_path('app/cameras/'.$id.'.kick');
        if (is_file($marker) && (time() - filemtime($marker)) < 2) {
            return;
        }
        @file_put_contents($marker, (string) time());

        $php = defined('PHP_BINARY') && PHP_BINARY ? PHP_BINARY : 'php';
        $artisan = base_path('artisan');
        $cmd = 'start /B "" "'.$php.'" "'.$artisan.'" camera:capture '.$id.' --once > NUL 2>&1';

        try {
            pclose(popen($cmd, 'r'));
        } catch (\Throwable $e) {
        }
    }

    protected function rtspUrl(array $cam): string
    {
        $url = $cam['rtsp_url'];

        if (! empty($cam['username']) && strpos($url, '@') === false) {
            $cred = rawurlencode($cam['username']).':'.rawurlencode($cam['password'] ?? '');
            $url = preg_replace('#^rtsp://#', 'rtsp://'.$cred.'@', $url);
        }

        return $url;
    }

    protected function ffmpegDetail(Process $process): string
    {
        $out = trim($process->getErrorOutput());

        if ($out === '') {
            return '';
        }

        $out = preg_replace('#://[^/\s:]+:[^/\s@]+@#', '://***@', $out);
        $out = preg_replace('/\s+/', ' ', $out);

        return mb_substr($out, 0, 200);
    }

    protected function ffmpegBin(): string
    {
        $configured = env('FFMPEG_PATH', '');

        if ($configured && is_file($configured)) {
            return $configured;
        }

        $candidates = array_merge(
            glob('C:/Users/*/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_*/ffmpeg-*-full_build/bin/ffmpeg.exe') ?: [],
            ['C:/Program Files/ffmpeg/bin/ffmpeg.exe', 'C:/ffmpeg/bin/ffmpeg.exe']
        );

        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                return $path;
            }
        }

        return 'ffmpeg';
    }
}
