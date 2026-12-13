<?php

namespace App\Services;

use App\Exceptions\WhatsAppException;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Twilio\Exceptions\RestException;
use Twilio\Rest\Client;

class WhatsAppOtpService
{
    /**
     * Driver aktif: meta | cloud_api | twilio | twilio_messaging | fonnte | none
     */
    public function driver(): string
    {
        return (string) config('whatsapp.driver', 'none');
    }

    public function isConfigured(): bool
    {
        return match ($this->driver()) {
            'meta', 'cloud_api' => $this->metaIsConfigured(),
            'twilio' => $this->twilioVerifyIsConfigured(),
            'twilio_messaging' => $this->twilioMessagingIsConfigured(),
            'fonnte' => trim((string) config('services.fonnte.token', '')) !== '',
            default => false,
        };
    }

    /**
     * True bila driver memakai Twilio Verify: OTP dibuat & diverifikasi oleh
     * Twilio, sehingga aplikasi TIDAK membuat/membandingkan OTP lokal.
     */
    public function usesTwilioVerify(): bool
    {
        return $this->driver() === 'twilio' && $this->verifyServiceSid() !== '';
    }

    /**
     * Verifikasi kode lewat Twilio Verification Check.
     *
     * @return bool|null true=valid, false=tidak valid/kedaluwarsa, null=driver
     *                   ini tidak memakai Twilio Verify (verifikasi lokal).
     *
     * @throws WhatsAppException bila provider belum dikonfigurasi atau error.
     */
    public function verifyOtp(string $phone, string $code): ?bool
    {
        if (! $this->usesTwilioVerify()) {
            return null;
        }

        $to = PhoneNumber::toE164($phone);
        if ($to === null) {
            throw new WhatsAppException('Nomor WhatsApp tidak valid.', WhatsAppException::INVALID_NUMBER);
        }

        try {
            $check = $this->twilio()->verify->v2
                ->services($this->verifyServiceSid())
                ->verificationChecks
                ->create(['to' => $to, 'code' => $code]);
        } catch (RestException $e) {
            // Kode salah/kedaluwarsa/melebihi batas percobaan → bukan valid.
            if ($this->isInvalidCodeError($e)) {
                return false;
            }

            throw $this->mapTwilioError($e, 'Tidak dapat memverifikasi kode WhatsApp. Coba lagi nanti.');
        } catch (\Throwable $e) {
            throw $this->providerError('Tidak dapat menghubungi layanan WhatsApp. Coba lagi nanti.', $e);
        }

        return strtolower((string) ($check->status ?? '')) === 'approved';
    }

    /**
     * Mulai pengiriman OTP. Pada driver "twilio" (Verify), parameter $otp
     * diabaikan karena Twilio yang membuat kodenya.
     *
     * @return array{driver:string, to:string, status?:string, reference:?string}
     *
     * @throws WhatsAppException bila provider belum dikonfigurasi atau menolak permintaan.
     */
    public function sendOtp(string $phone, string $otp, ?string $name = null): array
    {
        $normalized = PhoneNumber::normalize($phone);
        if ($normalized === null) {
            throw new WhatsAppException('Nomor WhatsApp tidak valid.', WhatsAppException::INVALID_NUMBER);
        }

        return match ($this->driver()) {
            'meta', 'cloud_api' => $this->sendViaMeta($normalized, $otp, $name),
            'twilio' => $this->sendViaTwilioVerify($normalized),
            'twilio_messaging' => $this->sendViaTwilioMessaging($normalized, $otp, $name),
            'fonnte' => $this->sendViaFonnte($normalized, $otp, $name),
            default => throw new WhatsAppException(
                'Provider WhatsApp belum dikonfigurasi. Atur WHATSAPP_DRIVER dan kredensial provider di .env.',
                WhatsAppException::NOT_CONFIGURED
            ),
        };
    }

    // -----------------------------------------------------------------
    // Twilio
    // -----------------------------------------------------------------

    protected function sendViaTwilioVerify(string $phone): array
    {
        $missing = $this->twilioVerifyMissingKeys();
        if ($missing !== []) {
            throw new WhatsAppException(
                'Twilio Verify belum dikonfigurasi. Isi di .env: '.implode(', ', $missing).'.',
                WhatsAppException::NOT_CONFIGURED
            );
        }

        $to = PhoneNumber::toE164($phone);
        $channel = $this->verifyChannel();

        try {
            $verification = $this->twilio()->verify->v2
                ->services($this->verifyServiceSid())
                ->verifications
                ->create($to, $channel);
        } catch (RestException $e) {
            throw $this->mapTwilioError($e, 'Twilio menolak permintaan pengiriman verifikasi.');
        } catch (\Throwable $e) {
            throw $this->providerError('Tidak dapat menghubungi Twilio. Coba lagi nanti.', $e);
        }

        $status = strtolower((string) ($verification->status ?? ''));
        if (! in_array($status, ['pending', 'approved'], true)) {
            throw new WhatsAppException(
                'Twilio tidak mengonfirmasi pengiriman verifikasi (status: '.($status !== '' ? $status : 'tidak diketahui').').',
                WhatsAppException::PROVIDER_ERROR
            );
        }

        return [
            'driver' => 'twilio_verify',
            'to' => $to,
            'status' => $status,
            'reference' => $verification->sid ?? null,
        ];
    }

    protected function sendViaTwilioMessaging(string $phone, string $otp, ?string $name): array
    {
        $missing = $this->twilioMessagingMissingKeys();
        if ($missing !== []) {
            throw new WhatsAppException(
                'Twilio Messaging belum dikonfigurasi. Isi di .env: '.implode(', ', $missing).'.',
                WhatsAppException::NOT_CONFIGURED
            );
        }

        $to = PhoneNumber::toE164($phone);
        $from = trim((string) config('services.twilio.whatsapp_from'));
        if (! str_starts_with($from, 'whatsapp:')) {
            $from = 'whatsapp:'.$from;
        }

        try {
            $message = $this->twilio()->messages->create('whatsapp:'.$to, [
                'from' => $from,
                'body' => $this->otpMessage($otp, (int) config('otp.ttl_minutes', 5), $name),
            ]);
        } catch (RestException $e) {
            throw $this->mapTwilioError($e, 'Twilio menolak permintaan pengiriman pesan.');
        } catch (\Throwable $e) {
            throw $this->providerError('Tidak dapat menghubungi Twilio. Coba lagi nanti.', $e);
        }

        $status = strtolower((string) ($message->status ?? ''));
        if (! in_array($status, ['queued', 'sending', 'sent', 'accepted', 'scheduled'], true)) {
            throw new WhatsAppException(
                'Twilio tidak mengonfirmasi pengiriman pesan (status: '.($status !== '' ? $status : 'tidak diketahui').').',
                WhatsAppException::PROVIDER_ERROR
            );
        }

        return [
            'driver' => 'twilio_messaging',
            'to' => $to,
            'status' => $status,
            'reference' => $message->sid ?? null,
        ];
    }

    protected function verifyChannel(): string
    {
        $channel = strtolower(trim((string) config('services.twilio.verify_channel', 'whatsapp')));

        return $channel === 'sms' ? 'sms' : 'whatsapp';
    }

    protected function verifyServiceSid(): string
    {
        return trim((string) config('services.twilio.verify_service_sid', ''));
    }

    /**
     * @return array{sid:string, token:string}
     */
    protected function twilioCredentials(): array
    {
        return [
            'sid' => trim((string) config('services.twilio.account_sid', '')),
            'token' => trim((string) config('services.twilio.auth_token', '')),
        ];
    }

    /**
     * Daftar variabel .env yang belum diisi untuk mode Twilio Verify.
     *
     * @return list<string>
     */
    protected function twilioVerifyMissingKeys(): array
    {
        $creds = $this->twilioCredentials();
        $missing = [];
        if ($creds['sid'] === '') {
            $missing[] = 'TWILIO_ACCOUNT_SID';
        }
        if ($creds['token'] === '') {
            $missing[] = 'TWILIO_AUTH_TOKEN';
        }
        if ($this->verifyServiceSid() === '') {
            $missing[] = 'TWILIO_VERIFY_SERVICE_SID';
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    protected function twilioMessagingMissingKeys(): array
    {
        $creds = $this->twilioCredentials();
        $missing = [];
        if ($creds['sid'] === '') {
            $missing[] = 'TWILIO_ACCOUNT_SID';
        }
        if ($creds['token'] === '') {
            $missing[] = 'TWILIO_AUTH_TOKEN';
        }
        if (trim((string) config('services.twilio.whatsapp_from', '')) === '') {
            $missing[] = 'TWILIO_WHATSAPP_FROM';
        }

        return $missing;
    }

    protected function twilioVerifyIsConfigured(): bool
    {
        return $this->twilioVerifyMissingKeys() === [];
    }

    protected function twilioMessagingIsConfigured(): bool
    {
        return $this->twilioMessagingMissingKeys() === [];
    }

    protected function twilio(): Client
    {
        $creds = $this->twilioCredentials();
        if ($creds['sid'] === '' || $creds['token'] === '') {
            throw new WhatsAppException(
                'Twilio belum dikonfigurasi. Isi TWILIO_ACCOUNT_SID dan TWILIO_AUTH_TOKEN di .env.',
                WhatsAppException::NOT_CONFIGURED
            );
        }

        return new Client($creds['sid'], $creds['token']);
    }

    protected function isInvalidCodeError(RestException $e): bool
    {
        return in_array((int) $e->getCode(), [20404, 60200, 60202], true);
    }

    /**
     * Petakan RestException Twilio ke pesan aman (tanpa kredensial/OTP).
     */
    protected function mapTwilioError(RestException $e, string $fallback): WhatsAppException
    {
        $code = (int) $e->getCode();

        if (in_array($code, [20003, 20005, 20403], true)) {
            Log::warning('[WhatsApp] Twilio auth ditolak', ['code' => $code, 'status' => $e->getStatusCode()]);

            return new WhatsAppException(
                'Autentikasi Twilio gagal. Periksa TWILIO_ACCOUNT_SID dan TWILIO_AUTH_TOKEN di .env.',
                WhatsAppException::NOT_CONFIGURED,
                $e
            );
        }

        if (in_array($code, [21211, 21608, 21408, 60215], true)) {
            Log::warning('[WhatsApp] Twilio nomor ditolak', ['code' => $code]);

            return new WhatsAppException(
                'Nomor WhatsApp tidak valid atau tidak dapat dijangkau. Contoh format: 081234567890.',
                WhatsAppException::INVALID_NUMBER,
                $e
            );
        }

        Log::warning('[WhatsApp] Twilio menolak', ['code' => $code, 'status' => $e->getStatusCode()]);

        return new WhatsAppException($fallback.' Periksa konfigurasi Twilio dan status channel WhatsApp.', WhatsAppException::PROVIDER_ERROR, $e);
    }

    protected function providerError(string $message, \Throwable $e): WhatsAppException
    {
        Log::warning('[WhatsApp] Twilio error', ['error' => $e->getMessage()]);

        return new WhatsAppException($message, WhatsAppException::PROVIDER_ERROR, $e);
    }

    protected function otpMessage(string $otp, int $ttlMinutes, ?string $name): string
    {
        $label = config('otp.app_label', 'ABSENSI MAGANG');
        $greeting = $name ? "Halo {$name},\n\n" : '';

        return $greeting."Kode OTP {$label} Anda: {$otp}\n\n"
            ."Kode berlaku {$ttlMinutes} menit dan hanya bisa dipakai sekali.\n"
            ."Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku sebagai admin.\n\n"
            .'Jika Anda tidak meminta reset password, abaikan pesan ini.';
    }

    // -----------------------------------------------------------------
    // WhatsApp Cloud API (Meta)
    // -----------------------------------------------------------------

    /**
     * @return list<string>
     */
    public function metaMissingKeys(): array
    {
        $missing = [];

        if (trim((string) $this->metaConfig('base_url')) === '') {
            $missing[] = 'WHATSAPP_CLOUD_BASE_URL';
        }
        if (trim((string) $this->metaConfig('graph_api_version')) === '') {
            $missing[] = 'WHATSAPP_GRAPH_API_VERSION';
        }
        if (trim((string) $this->metaConfig('phone_number_id')) === '') {
            $missing[] = 'WHATSAPP_PHONE_NUMBER_ID';
        }
        if (trim((string) $this->metaConfig('access_token')) === '') {
            $missing[] = 'WHATSAPP_ACCESS_TOKEN';
        }
        if (trim((string) $this->metaConfig('template')) === '') {
            $missing[] = 'WHATSAPP_OTP_TEMPLATE';
        }

        return $missing;
    }

    public function metaIsConfigured(): bool
    {
        return $this->metaMissingKeys() === [];
    }

    /**
     * Mode uji Meta: hanya nomor yang terdaftar sebagai "recipient testing
     * phone number" di dashboard Meta yang boleh dikirimi OTP.
     */
    public function metaTestModeEnabled(): bool
    {
        return (bool) $this->metaConfig('test_mode');
    }

    public function isAllowedMetaTestRecipient(string $phone): bool
    {
        $allowed = $this->metaConfig('test_recipients');
        $allowed = is_array($allowed) ? $allowed : [];

        $normalized = PhoneNumber::normalize($phone);
        if ($normalized === null) {
            return false;
        }

        foreach ($allowed as $candidate) {
            if (PhoneNumber::normalize((string) $candidate) === $normalized) {
                return true;
            }
        }

        return false;
    }

    /**
     * Endpoint resmi Meta:
     * POST {base}/{version}/{phone_number_id}/messages
     */
    public function metaMessagesUrl(): string
    {
        $base = rtrim((string) $this->metaConfig('base_url'), '/');
        $version = trim((string) $this->metaConfig('graph_api_version'), '/');
        $phoneId = trim((string) $this->metaConfig('phone_number_id'));

        $segments = array_values(array_filter([$version, $phoneId, 'messages'], fn ($part) => $part !== ''));

        return $base.'/'.implode('/', $segments);
    }

    /**
     * @return mixed
     */
    protected function metaConfig(string $key)
    {
        $meta = config('whatsapp.meta');

        if (is_array($meta) && array_key_exists($key, $meta)) {
            return $meta[$key];
        }

        // Fallback ke blok lama "cloud_api" bila config belum di-refresh.
        return config('whatsapp.cloud_api.'.$key);
    }

    /**
     * Kirim OTP lewat WhatsApp Cloud API Meta memakai template yang telah
     * disetujui Meta. Nomor tujuan memakai format internasional tanpa "+"
     * (contoh: 628123456789) sesuai permintaan Meta.
     *
     * @throws WhatsAppException
     */
    protected function sendViaMeta(string $phone, string $otp, ?string $name): array
    {
        $missing = $this->metaMissingKeys();
        if ($missing !== []) {
            throw new WhatsAppException(
                'WhatsApp Cloud API (Meta) belum dikonfigurasi. Isi di .env: '.implode(', ', $missing).'. '
                .'Ambil Phone Number ID & access token di dashboard Meta (WhatsApp > API Setup), lalu jalankan: php artisan optimize:clear.',
                WhatsAppException::NOT_CONFIGURED
            );
        }

        if ($this->metaTestModeEnabled() && ! $this->isAllowedMetaTestRecipient($phone)) {
            throw new WhatsAppException(
                'Nomor tujuan belum terdaftar sebagai penerima uji Meta. Tambahkan nomor ini ke WHATSAPP_TEST_RECIPIENTS di .env '
                .'(mode uji) atau matikan WHATSAPP_TEST_MODE bila sudah siap memakai nomor produksi.',
                WhatsAppException::TEST_RECIPIENT_NOT_ALLOWED
            );
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => (string) $this->metaConfig('template'),
                'language' => ['code' => (string) $this->metaConfig('template_lang', 'id')],
                'components' => $this->metaTemplateComponents($otp),
            ],
        ];

        try {
            $response = Http::timeout((int) config('whatsapp.timeout', 15))
                ->withToken((string) $this->metaConfig('access_token'))
                ->acceptJson()
                ->post($this->metaMessagesUrl(), $payload);
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp] koneksi ke Meta Cloud API gagal', ['error' => $e->getMessage()]);

            throw new WhatsAppException(
                'Tidak dapat menghubungi WhatsApp Cloud API Meta. Coba lagi nanti.',
                WhatsAppException::PROVIDER_ERROR,
                $e
            );
        }

        $json = $response->json() ?? [];

        if (! $response->successful()) {
            throw $this->mapMetaError($response->status(), is_array($json) ? $json : []);
        }

        $messageId = $json['messages'][0]['id'] ?? null;

        if (! is_string($messageId) || $messageId === '') {
            Log::warning('[WhatsApp] Meta tidak mengembalikan message id', ['status' => $response->status()]);

            throw new WhatsAppException(
                'WhatsApp Cloud API tidak mengonfirmasi pengiriman (tidak ada message id).',
                WhatsAppException::PROVIDER_ERROR
            );
        }

        Log::info('[WhatsApp] OTP dikirim via Meta Cloud API', [
            'message_id' => $messageId,
            'template' => (string) $this->metaConfig('template'),
            'test_mode' => $this->metaTestModeEnabled(),
        ]);

        return [
            'driver' => 'meta',
            'to' => $phone,
            'status' => 'accepted',
            'reference' => $messageId,
        ];
    }

    /**
     * @return list<array<string,mixed>>
     */
    protected function metaTemplateComponents(string $otp): array
    {
        $components = [[
            'type' => 'body',
            'parameters' => [['type' => 'text', 'text' => $otp]],
        ]];

        if ($this->metaConfig('template_has_button')) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => '0',
                'parameters' => [['type' => 'text', 'text' => $otp]],
            ];
        }

        return $components;
    }

    /**
     * Petakan respons error Meta ke pesan aman. OTP & access token TIDAK
     * pernah ikut ke dalam pesan maupun log.
     *
     * @param  array<string,mixed>  $json
     */
    protected function mapMetaError(int $status, array $json): WhatsAppException
    {
        $error = is_array($json['error'] ?? null) ? $json['error'] : [];
        $code = (int) ($error['code'] ?? 0);
        $subcode = (int) ($error['error_subcode'] ?? 0);
        $detail = is_string($error['message'] ?? null) ? $error['message'] : '';

        // Log TANPA isi payload (payload memuat OTP).
        Log::warning('[WhatsApp] Meta Cloud API menolak', [
            'http_status' => $status,
            'error_code' => $code,
            'error_subcode' => $subcode,
            'detail' => mb_substr($detail, 0, 180),
        ]);

        // 190 / 463 : access token tidak valid atau kedaluwarsa.
        if (in_array($code, [190, 463], true)) {
            return new WhatsAppException(
                'Access token WhatsApp Cloud API ditolak Meta. Perbarui WHATSAPP_ACCESS_TOKEN di .env (token berumur pendek).',
                WhatsAppException::NOT_CONFIGURED
            );
        }

        // 33 : Phone Number ID tidak ditemukan / tidak milik app ini.
        if ($code === 33 || $code === 100) {
            return new WhatsAppException(
                'WhatsApp Cloud API menolak konfigurasi (Phone Number ID atau template tidak valid). '
                .'Cek WHATSAPP_PHONE_NUMBER_ID dan WHATSAPP_OTP_TEMPLATE di .env serta status persetujuan template di dashboard Meta.',
                WhatsAppException::NOT_CONFIGURED
            );
        }

        // 131009 : nomor tujuan tidak valid / tidak terdaftar.
        if ($code === 131009) {
            return new WhatsAppException(
                'Nomor WhatsApp tujuan ditolak Meta. Pastikan nomor aktif dan dalam format internasional (contoh: 628123456789).',
                WhatsAppException::INVALID_NUMBER
            );
        }

        // 131047 : pesan di luar jendela 24 jam tanpa template yang disetujui.
        if ($code === 131047) {
            return new WhatsAppException(
                'Meta menolak pesan di luar jendela interaksi 24 jam. Pastikan template OTP disetujui dan memakai parameter body yang benar.',
                WhatsAppException::PROVIDER_ERROR
            );
        }

        // 131056 / 131049 / 80007 : rate limit.
        if (in_array($code, [131056, 131049, 80007, 4, 17], true)) {
            return new WhatsAppException(
                'Batas pengiriman WhatsApp tercapai (Meta rate limit). Tunggu beberapa saat lalu coba lagi.',
                WhatsAppException::PROVIDER_ERROR
            );
        }

        // 368 : nomor pengirim diblokir sementara oleh Meta.
        if ($code === 368) {
            return new WhatsAppException(
                'Nomor WhatsApp pengirim diblokir sementara oleh Meta. Periksa status akun di dashboard Meta.',
                WhatsAppException::PROVIDER_ERROR
            );
        }

        // 131026 : pesan tidak dapat deliver.
        if ($code === 131026) {
            return new WhatsAppException(
                'Pesan WhatsApp tidak dapat diantar ke nomor tujuan.',
                WhatsAppException::PROVIDER_ERROR
            );
        }

        return new WhatsAppException(
            'WhatsApp Cloud API menolak permintaan (HTTP '.$status.'). Periksa konfigurasi Meta di dashboard dan log server.',
            WhatsAppException::PROVIDER_ERROR
        );
    }

    // -----------------------------------------------------------------
    // Provider lain (fonnte)
    // -----------------------------------------------------------------

    private function transportErrorCategory(\Throwable $exception): string
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'ssl') || str_contains($message, 'certificate') || str_contains($message, 'cainfo')) {
            return 'ssl_certificate';
        }

        if (str_contains($message, 'timed out') || str_contains($message, 'timeout')) {
            return 'timeout';
        }

        if (str_contains($message, 'could not resolve') || str_contains($message, 'name or service not known') || str_contains($message, 'dns')) {
            return 'dns';
        }

        return 'connection';
    }

    protected function sendViaFonnte(string $phone, string $otp, ?string $name): array
    {
        $token = trim((string) config('services.fonnte.token', ''));
        if ($token === '') {
            Log::warning('[WhatsApp] fonnte not configured', [
                'driver' => 'fonnte',
                'category' => 'missing_token',
                'phone' => PhoneNumber::mask($phone),
            ]);
            throw new WhatsAppException(
                'Gateway WhatsApp (Fonnte) belum dikonfigurasi. Isi FONNTE_TOKEN di .env.',
                WhatsAppException::NOT_CONFIGURED
            );
        }

        Log::info('[WhatsApp] fonnte request started', [
            'driver' => 'fonnte',
            'phone' => PhoneNumber::mask($phone),
        ]);

        try {
            $response = Http::timeout((int) config('services.fonnte.timeout', 15))
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post(rtrim((string) config('services.fonnte.base_url', 'https://api.fonnte.com'), '/').'/send', [
                    'target' => $phone,
                    'message' => $this->otpMessage($otp, (int) config('otp.ttl_minutes', 5), $name),
                    'countryCode' => (string) config('whatsapp.fonnte.country_code', '62'),
                ]);
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp] fonnte transport error', [
                'driver' => 'fonnte',
                'category' => $this->transportErrorCategory($e),
                'error_class' => $e::class,
                'phone' => PhoneNumber::mask($phone),
            ]);
            throw new WhatsAppException('Tidak dapat menghubungi provider WhatsApp. Coba lagi nanti.', WhatsAppException::PROVIDER_ERROR, $e);
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $providerStatus = $json['status'] ?? null;
        $ok = $response->successful() && $providerStatus === true;

        if (! $ok) {
            Log::warning('[WhatsApp] fonnte provider error', [
                'driver' => 'fonnte',
                'category' => $response->successful() ? 'provider_rejected' : 'http_error',
                'http_status' => $response->status(),
                'provider_status' => is_bool($providerStatus) ? ($providerStatus ? 'true' : 'false') : gettype($providerStatus),
                'phone' => PhoneNumber::mask($phone),
            ]);
            throw new WhatsAppException('Layanan WhatsApp sedang tidak tersedia. Silakan coba lagi nanti.', WhatsAppException::PROVIDER_ERROR);
        }

        Log::info('[WhatsApp] fonnte request accepted', [
            'driver' => 'fonnte',
            'category' => 'accepted_by_provider',
            'http_status' => $response->status(),
            'provider_status' => 'true',
            'phone' => PhoneNumber::mask($phone),
        ]);

        return [
            'driver' => 'fonnte',
            'to' => $phone,
            'status' => 'accepted',
            'reference' => $json['id'] ?? ($json['process'] ?? null),
        ];
    }
}
