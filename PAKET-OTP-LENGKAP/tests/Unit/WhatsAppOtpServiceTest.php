<?php

namespace Tests\Unit;

use App\Exceptions\WhatsAppException;
use App\Services\WhatsAppOtpService;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppOtpServiceTest extends TestCase
{
    private function configureTwilio(array $overrides = []): void
    {
        config(array_merge([
            'whatsapp.driver' => 'twilio',
            'services.twilio.account_sid' => '',
            'services.twilio.auth_token' => '',
            'services.twilio.whatsapp_from' => '',
            'services.twilio.verify_service_sid' => '',
            'services.twilio.verify_channel' => 'whatsapp',
        ], $overrides));
    }

    public function test_kredensial_kosong_dianggap_belum_dikonfigurasi(): void
    {
        $this->configureTwilio();

        $service = new WhatsAppOtpService;

        $this->assertSame('twilio', $service->driver());
        $this->assertFalse($service->isConfigured());
        $this->assertFalse($service->usesTwilioVerify());
        $this->assertNull($service->verifyOtp('628123456789', '123456'));
    }

    public function test_twilio_verify_terkonfigurasi(): void
    {
        $this->configureTwilio([
            'services.twilio.account_sid' => 'AC-test',
            'services.twilio.auth_token' => 'token-test',
            'services.twilio.verify_service_sid' => 'VA-test',
        ]);

        $service = new WhatsAppOtpService;

        $this->assertTrue($service->isConfigured());
        $this->assertTrue($service->usesTwilioVerify());
    }

    public function test_twilio_tanpa_verify_sid_belum_terkonfigurasi(): void
    {
        // Driver "twilio" = Verify. Tanpa verify_sid, TIDAK otomatis beralih
        // ke messaging dan dianggap belum dikonfigurasi.
        $this->configureTwilio([
            'services.twilio.account_sid' => 'AC-test',
            'services.twilio.auth_token' => 'token-test',
            'services.twilio.whatsapp_from' => 'whatsapp:+14155238886',
        ]);

        $service = new WhatsAppOtpService;

        $this->assertFalse($service->isConfigured());
        $this->assertFalse($service->usesTwilioVerify());
    }

    public function test_twilio_messaging_eksplisit_verifikasi_lokal(): void
    {
        $this->configureTwilio([
            'whatsapp.driver' => 'twilio_messaging',
            'services.twilio.account_sid' => 'AC-test',
            'services.twilio.auth_token' => 'token-test',
            'services.twilio.whatsapp_from' => 'whatsapp:+14155238886',
        ]);

        $service = new WhatsAppOtpService;

        $this->assertTrue($service->isConfigured());
        $this->assertFalse($service->usesTwilioVerify());
        $this->assertNull($service->verifyOtp('628123456789', '123456'));
    }

    public function test_format_e164_untuk_twilio(): void
    {
        $this->assertSame('+628123456789', PhoneNumber::toE164('08123456789'));
        $this->assertSame('+628123456789', PhoneNumber::toE164('+62 812-3456-789'));
        $this->assertNull(PhoneNumber::toE164(''));
        $this->assertNull(PhoneNumber::toE164(null));
    }

    // -----------------------------------------------------------------
    // Meta WhatsApp Cloud API
    // -----------------------------------------------------------------

    /**
     * @param  array<string,mixed>  $overrides
     */
    private function configureMeta(array $overrides = []): void
    {
        config(array_merge([
            'whatsapp.driver' => 'meta',
            'whatsapp.meta.base_url' => 'https://graph.facebook.com',
            'whatsapp.meta.graph_api_version' => 'v24.0',
            'whatsapp.meta.phone_number_id' => '123456789012345',
            'whatsapp.meta.access_token' => 'token-uji',
            'whatsapp.meta.template' => 'otp_absensi',
            'whatsapp.meta.template_lang' => 'id',
            'whatsapp.meta.template_has_button' => false,
            'whatsapp.meta.test_mode' => false,
            'whatsapp.meta.test_recipients' => [],
        ], $overrides));
    }

    public function test_meta_terkonfigurasi_lengkap(): void
    {
        $this->configureMeta();

        $service = new WhatsAppOtpService;

        $this->assertSame('meta', $service->driver());
        $this->assertTrue($service->isConfigured());
        $this->assertSame([], $service->metaMissingKeys());
        $this->assertFalse($service->usesTwilioVerify());
        $this->assertSame(
            'https://graph.facebook.com/v24.0/123456789012345/messages',
            $service->metaMessagesUrl()
        );
    }

    public function test_meta_kredensial_kosong_menyebut_kunci_yang_kurang(): void
    {
        $this->configureMeta([
            'whatsapp.meta.access_token' => '',
            'whatsapp.meta.phone_number_id' => '',
            'whatsapp.meta.template' => '',
        ]);

        $service = new WhatsAppOtpService;

        $this->assertFalse($service->isConfigured());
        $this->assertSame([
            'WHATSAPP_PHONE_NUMBER_ID',
            'WHATSAPP_ACCESS_TOKEN',
            'WHATSAPP_OTP_TEMPLATE',
        ], $service->metaMissingKeys());
    }

    public function test_mode_uji_meta_membatasi_nomor_tujuan(): void
    {
        $this->configureMeta([
            'whatsapp.meta.test_mode' => true,
            'whatsapp.meta.test_recipients' => ['628123456789'],
        ]);

        $service = new WhatsAppOtpService;

        $this->assertTrue($service->metaTestModeEnabled());
        $this->assertFalse($service->isAllowedMetaTestRecipient('081299999999'));
        $this->assertTrue($service->isAllowedMetaTestRecipient('08123456789'));
        $this->assertTrue($service->isAllowedMetaTestRecipient('+62 812-3456-789'));
    }

    public function test_driver_cloud_api_lama_masih_didukung(): void
    {
        $this->configureMeta(['whatsapp.driver' => 'cloud_api']);

        $service = new WhatsAppOtpService;

        $this->assertSame('cloud_api', $service->driver());
        $this->assertTrue($service->isConfigured());
    }

    public function test_fonnte_mengirim_form_dengan_header_dan_tanpa_meta(): void
    {
        config([
            'whatsapp.driver' => 'fonnte',
            'services.fonnte.base_url' => 'https://api.fonnte.test',
            'services.fonnte.token' => 'token-fonnte-uji',
            'services.fonnte.timeout' => 15,
            'otp.ttl_minutes' => 5,
        ]);
        Http::fake([
            'https://api.fonnte.test/send' => Http::response([
                'status' => true,
                'id' => 'process-123',
            ], 200),
        ]);

        $service = new WhatsAppOtpService;
        $result = $service->sendOtp('08123456789', '123456', 'Peserta');

        $this->assertSame('fonnte', $service->driver());
        $this->assertTrue($service->isConfigured());
        $this->assertSame('628123456789', $result['to']);
        $this->assertSame('process-123', $result['reference']);
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.fonnte.test/send'
                && $request->header('Authorization')[0] === 'token-fonnte-uji'
                && $request['target'] === '628123456789'
                && $request['countryCode'] === '62'
                && str_contains((string) $request['message'], '123456');
        });
    }

    public function test_fonnte_status_false_ditolak(): void
    {
        config([
            'whatsapp.driver' => 'fonnte',
            'services.fonnte.token' => 'token-fonnte-uji',
        ]);
        Http::fake([
            '*' => Http::response(['status' => false, 'detail' => 'device offline'], 200),
        ]);

        $this->expectException(WhatsAppException::class);
        (new WhatsAppOtpService)->sendOtp('628123456789', '123456');
    }

    public function test_fonnte_token_kosong_tidak_terkonfigurasi(): void
    {
        config([
            'whatsapp.driver' => 'fonnte',
            'services.fonnte.token' => '',
        ]);

        $service = new WhatsAppOtpService;

        $this->assertFalse($service->isConfigured());
        $this->expectException(WhatsAppException::class);
        $service->sendOtp('628123456789', '123456');
    }

    public function test_fonnte_http_error_ditolak_tanpa_detail_sensitif(): void
    {
        config([
            'whatsapp.driver' => 'fonnte',
            'services.fonnte.token' => 'token-fonnte-uji',
        ]);
        Http::fake(['*' => Http::response(['message' => 'unauthorized'], 401)]);

        try {
            (new WhatsAppOtpService)->sendOtp('628123456789', '123456');
            $this->fail('Expected WhatsAppException.');
        } catch (WhatsAppException $exception) {
            $this->assertSame(WhatsAppException::PROVIDER_ERROR, $exception->errorCode);
            $this->assertSame('Layanan WhatsApp sedang tidak tersedia. Silakan coba lagi nanti.', $exception->getMessage());
        }
    }

    public function test_fonnte_transport_error_ditangani(): void
    {
        config([
            'whatsapp.driver' => 'fonnte',
            'services.fonnte.token' => 'token-fonnte-uji',
        ]);
        Http::fake(['*' => fn () => throw new \RuntimeException('simulated timeout')]);

        $this->expectException(WhatsAppException::class);
        $this->expectExceptionMessage('Tidak dapat menghubungi provider WhatsApp. Coba lagi nanti.');
        (new WhatsAppOtpService)->sendOtp('628123456789', '123456');
    }
}
