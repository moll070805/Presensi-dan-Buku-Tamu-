<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OcrService
{
    protected $ocrServiceUrl;

    protected $ocrPythonUrl;

    protected $timeout;

    protected $connectTimeout;

    public function __construct()
    {
        $this->ocrServiceUrl = config('ocr.service_url', config('face.service_url', 'http://127.0.0.1:5001'));
        $this->ocrPythonUrl = rtrim((string) config('ocr.python_url', 'http://127.0.0.1:8001'), '/');
        $this->timeout = min(25, (int) config('ocr.timeout', 25));
        $this->connectTimeout = min(5, (int) config('ocr.connect_timeout', 3));
    }

    protected function engine(): string
    {
        return strtolower((string) config('ocr.engine', 'auto'));
    }

    public function status(): array
    {
        $legacy = $this->legacyStatus();
        try {
            $response = Http::connectTimeout($this->connectTimeout)->timeout(4)
                ->get($this->ocrPythonUrl.'/py/ocr/health');

            if (! $response->successful()) {
                return $legacy + ['v6' => ['online' => false, 'error' => 'HTTP '.$response->status()]];
            }

            $d = $response->json('data', []);
            $v6 = [
                'online' => (bool) ($d['online'] ?? false),
                'tesseract' => $d['tesseract'] ?? null,
                'paddleocr' => $d['paddleocr'] ?? null,
            ];
            if ($v6['online']) {
                return array_merge($legacy, ['online' => true, 'ocr' => 'v6', 'v6' => $v6]);
            }

            return $legacy + ['v6' => $v6];
        } catch (\Exception $e) {
            return $legacy + ['v6' => ['online' => false, 'error' => 'python-api :8001 tidak tersambung']];
        }
    }

    protected function legacyStatus(): array
    {
        try {
            $response = Http::connectTimeout($this->connectTimeout)->timeout(4)
                ->get(rtrim($this->ocrServiceUrl, '/').'/');

            if (! $response->successful()) {
                return ['online' => false, 'ocr' => 'unknown', 'error' => 'HTTP '.$response->status()];
            }

            return [
                'online' => true,
                'ocr' => $response->json('ocr', 'unknown'),
                'model' => $response->json('model', 'unknown'),
                'error' => $response->json('ocr_error'),
            ];
        } catch (\Exception $e) {
            Log::warning('OCR status check gagal: '.$e->getMessage());

            return ['online' => false, 'ocr' => 'down', 'error' => 'SERVICE_DOWN: face-service tidak tersambung di '.$this->ocrServiceUrl];
        }
    }

    public function scanKtp($file, ?string $target = null, bool $debug = false): array
    {
        $engine = $this->engine();
        if ($engine === 'legacy') {
            return $this->scanLegacy($file);
        }
        if ($engine === 'v6') {
            return $this->scanV6($file, $target, $debug);
        }

        try {
            return $this->scanV6($file, $target, $debug);
        } catch (\Exception $e) {
            $code = (int) $e->getCode();
            if (in_array($code, [400, 413, 422])) {
                throw $e;
            }
            Log::warning('OCR V6 gagal, fallback legacy: '.$e->getMessage());

            return $this->scanLegacy($file);
        }
    }

    protected function scanV6($file, ?string $target = null, bool $debug = false): array
    {
        $url = $this->ocrPythonUrl.'/py/ocr/ktp';
        $query = [];
        if ($target) {
            $query['target'] = $target;
        }
        if ($debug) {
            $query['debug'] = '1';
        }
        if ($query) {
            $url .= '?'.http_build_query($query);
        }

        try {
            $response = Http::connectTimeout($this->connectTimeout)->timeout($this->timeout)->attach(
                'file', file_get_contents($file->getRealPath()), 'ktp.jpg'
            )->post($url);

            if ($response->status() === 503) {
                throw new \Exception('NOT_INSTALLED: mesin OCR V6 belum siap (tesseract/paddle). Cek GET /py/ocr/health.', 503);
            }

            return $this->normalizeResponse($response, 'python-api :8001. Jalankan: .\\python-api.bat lalu curl http://127.0.0.1:8001/py/ocr/health');
        } catch (ConnectionException $e) {
            Log::warning('OCR V6 gagal koneksi: '.$e->getMessage());
            throw new \Exception('SERVICE_DOWN: python-api tidak tersambung di '.$this->ocrPythonUrl.'. Jalankan: .\\python-api.bat', 503);
        }
    }

    protected function scanLegacy($file): array
    {
        $url = rtrim($this->ocrServiceUrl, '/').'/ocr-ktp';

        try {
            $response = Http::connectTimeout($this->connectTimeout)->timeout($this->timeout)->attach(
                'image', file_get_contents($file->getRealPath()), 'ktp.jpg'
            )->post($url);

            if ($response->status() === 503) {
                throw new \Exception('NOT_INSTALLED: mesin OCR belum terinstall. Jalankan: pip install -r requirements.txt lalu restart face-service.', 503);
            }

            return $this->normalizeResponse($response, 'face-service tidak tersambung di '.$this->ocrServiceUrl.'. Pastikan sudah jalan: .\\face-service.bat lalu curl http://127.0.0.1:5001/');
        } catch (ConnectionException $e) {
            Log::warning('OCR KTP gagal koneksi: '.$e->getMessage());

            throw new \Exception('SERVICE_DOWN: face-service tidak tersambung di '.$this->ocrServiceUrl.'. Pastikan sudah jalan: .\\face-service.bat lalu curl http://127.0.0.1:5001/', 503);
        }
    }

    public function agamaIdOf(?string $name): ?int
    {
        $map = [
            'ISLAM' => 1, 'KRISTEN' => 2, 'KATOLIK' => 3,
            'HINDU' => 4, 'BUDDHA' => 5, 'KONGHUCU' => 6,
            'BUDHA' => 5, 'KHONGHUCU' => 6,
        ];
        if (! $name) {
            return null;
        }

        return $map[strtoupper(trim($name))] ?? null;
    }

    protected function normalizeResponse($response, string $downHint): array
    {
        $status = $response->status();
        $body = $response->json() ?? [];
        $payload = (isset($body['data']) && is_array($body['data'])) ? $body['data'] : $body;
        $err = $payload['error'] ?? $body['error'] ?? null;
        $errMsg = is_array($err) ? ($err['message'] ?? json_encode($err)) : $err;
        $raw = $payload['raw_lines'] ?? $body['raw_lines'] ?? $body['data']['raw_lines'] ?? null;
        if ($status === 503) {
            throw new \Exception('NOT_INSTALLED: '.($errMsg ?: 'mesin OCR belum siap'), 503);
        }

        if ($status === 422) {
            $msg = $errMsg ?: 'teks KTP tidak terbaca';
            if (is_array($raw) && count($raw) && ! str_contains($msg, 'Teks terbaca:')) {
                $msg .= ' [Teks terbaca: '.implode(' | ', array_slice($raw, 0, 8)).']';
            }
            $e = new \Exception('UNREADABLE: '.$msg, 422);
            $e->rawLines = is_array($raw) ? array_slice($raw, 0, 20) : [];
            throw $e;
        }

        if (! $response->successful()) {
            $msg = $errMsg ?: $response->body();
            throw new \Exception('OCR KTP gagal: '.$msg, $status ?: 500);
        }

        $data = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;
        if (isset($data['nama']) && ! isset($data['nama_lengkap'])) {
            $data['nama_lengkap'] = $data['nama'];
        }
        if (isset($data['nik']) && is_array($data['nik'])) {
            $data['nik_validation'] = $data['nik'];
            $data['nik'] = null;
        }
        if (isset($data['jenis_kelamin']) && in_array($data['jenis_kelamin'], ['L', 'P'], true)) {
            $data['jenis_kelamin'] = $data['jenis_kelamin'] === 'L' ? 'LAKI-LAKI' : 'PEREMPUAN';
        }

        $tanggal = $data['tanggal_lahir'] ?? null;
        if ($tanggal && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal)) {
            $data['tanggal_lahir'] = null;
        }

        $nik = isset($data['nik']) ? preg_replace('/\D/', '', (string) $data['nik']) : null;
        $data['nik'] = ($nik && strlen($nik) === 16) ? $nik : null;

        if (empty($data['agama_id']) && ! empty($data['agama'])) {
            $data['agama_id'] = $this->agamaIdOf($data['agama']);
        }

        $missing = [];
        foreach (['nik', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'alamat'] as $k) {
            if (empty($data[$k])) {
                $missing[] = $k;
            }
        }
        $data['missing'] = $missing;
        $data['partial'] = count($missing) > 0;
        if (! isset($data['raw_lines']) && is_array($response->json('raw_lines'))) {
            $data['raw_lines'] = $response->json('raw_lines');
        }

        return $data;
    }
}
