<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CameraService;
use App\Services\PresensiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class CameraController extends Controller
{
    protected $cameras;

    protected $presensi;

    public function __construct(CameraService $cameras, PresensiService $presensi)
    {
        $this->cameras = $cameras;
        $this->presensi = $presensi;
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->cameras->list(),
        ]);
    }

    public function snapshot(string $id)
    {
        try {
            $snap = $this->cameras->fetchSnapshot($id);

            return response($snap['contents'], 200, [
                'Content-Type' => $snap['content_type'],
                'Cache-Control' => 'no-store',
                'X-Frame-Stale' => ! empty($snap['stale']) ? '1' : '0',
                'X-Frame-Age' => (string) ($snap['age'] ?? 0),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CAMERA_SNAPSHOT_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function status(string $id): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => array_merge(['id' => $id], $this->cameras->frameMeta($id)),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CAMERA_STATUS_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function start(string $id): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => array_merge(['id' => $id], $this->cameras->startCamera($id)),
                'message' => 'Kamera dinyalakan',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CAMERA_START_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function stop(string $id): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => array_merge(['id' => $id], $this->cameras->stopCamera($id)),
                'message' => 'Kamera dimatikan',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CAMERA_STOP_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function stream(string $id)
    {
        try {
            if (! $this->cameras->isLive($id)) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'CAMERA_OFF',
                        'message' => 'Kamera mati, klik Nyalakan Kamera dulu',
                    ],
                ], 409);
            }

            $cmd = $this->cameras->mjpegCommand($id);
            $cmdLine = implode(' ', array_map('escapeshellarg', $cmd));

            set_time_limit(0);

            return response()->stream(function () use ($cmdLine) {
                $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                $proc = proc_open($cmdLine, $descriptors, $pipes);

                if (! is_resource($proc)) {
                    return;
                }

                fclose($pipes[0]);
                fclose($pipes[2]);
                stream_set_blocking($pipes[1], true);

                $boundary = 'frame';
                $buf = '';

                while (! feof($pipes[1])) {
                    if (connection_aborted()) {
                        break;
                    }

                    $chunk = fread($pipes[1], 65536);

                    if ($chunk === false || $chunk === '') {
                        usleep(20000);

                        if (feof($pipes[1])) {
                            break;
                        }

                        continue;
                    }

                    $buf .= $chunk;

                    while (true) {
                        $s = strpos($buf, "\xFF\xD8\xFF");

                        if ($s === false) {
                            if (strlen($buf) > 1048576) {
                                $buf = substr($buf, -512);
                            }

                            break;
                        }

                        $e = strpos($buf, "\xFF\xD9", $s + 3);

                        if ($e === false) {
                            $buf = substr($buf, $s);

                            break;
                        }

                        $jpg = substr($buf, $s, $e - $s + 2);
                        $buf = substr($buf, $e + 2);

                        if (strlen($jpg) < 1024) {
                            continue;
                        }

                        echo '--'.$boundary."\r\n";
                        echo "Content-Type: image/jpeg\r\n";
                        echo 'Content-Length: '.strlen($jpg)."\r\n\r\n";
                        echo $jpg."\r\n";

                        if (ob_get_level() > 0) {
                            @ob_flush();
                        }

                        @flush();

                        if (connection_aborted()) {
                            break 2;
                        }
                    }
                }

                @fclose($pipes[1]);
                @proc_terminate($proc);
                @proc_close($proc);
            }, 200, [
                'Content-Type' => 'multipart/x-mixed-replace; boundary=frame',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Connection' => 'close',
                'X-Accel-Buffering' => 'no',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CAMERA_STREAM_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }

    public function presensiMasukCamera(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'camera_id' => 'required|string|in:absen',
            ]);

            $snap = $this->cameras->fetchSnapshot($validated['camera_id']);

            $tmp = tempnam(sys_get_temp_dir(), 'hik_');
            file_put_contents($tmp, $snap['contents']);
            $file = new UploadedFile($tmp, 'hikvision.jpg', $snap['content_type'], null, true);

            try {
                $result = $this->presensi->presensiMasuk($file);
            } finally {
                @unlink($tmp);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Presensi masuk via Hikvision berhasil',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'PRESENSI_KAMERA_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], $e->getCode() ?: 500);
        }
    }
}
