<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HikEnrollService
{
    protected function base(): string
    {
        return rtrim((string) config('ocr.python_url', 'http://127.0.0.1:8001'), '/');
    }

    protected function secret(): string
    {
        return (string) env('HIK_EVENT_SECRET', '');
    }

    public function enrollPeserta(int|string $pesertaId): array
    {
        return $this->post("/py/camera/hik-sync/peserta/{$pesertaId}");
    }

    public function enrollTamu(string $tamuId): array
    {
        return $this->post("/py/camera/hik-sync/tamu/{$tamuId}");
    }

    public function enrollPegawai(int|string $pegawaiId): array
    {
        return $this->post("/py/camera/hik-sync/pegawai/{$pegawaiId}");
    }

    protected function post(string $path): array
    {
        try {
            $response = Http::connectTimeout(3)->timeout(30)->asForm()
                ->withHeaders(['X-Sync-Secret' => $this->secret()])
                ->post($this->base().$path, ['fd_id' => '1']);
            $body = $response->json() ?? [];

            return ['ok' => $response->successful() && ($body['success'] ?? false), 'status' => $response->status(), 'body' => $body];
        } catch (\Throwable $e) {
            Log::warning('HikEnroll gagal: '.$e->getMessage());

            return ['ok' => false, 'status' => 0, 'body' => ['error' => $e->getMessage()]];
        }
    }
}
