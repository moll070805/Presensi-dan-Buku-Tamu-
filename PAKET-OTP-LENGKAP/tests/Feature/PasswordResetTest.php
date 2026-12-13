<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\WhatsAppOtpService;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Driver PDO SQLite tidak tersedia di environment ini.');
        }

        parent::setUp();
    }

    private function makePeserta(string $email, ?string $phone = null): User
    {
        return User::create([
            'username' => 'peserta_'.substr(md5($email.microtime(true)), 0, 12),
            'nama_lengkap' => 'Peserta Uji',
            'email' => $email,
            'no_telp' => $phone,
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'is_active' => true,
        ]);
    }

    public function test_email_otp_dikirim_ke_alamat_penerima(): void
    {
        Mail::fake();
        $this->makePeserta('budi@example.com');

        $res = $this->postJson('/api/auth/forgot-password', [
            'channel' => 'email',
            'identifier' => 'budi@example.com',
        ]);

        $res->assertOk()->assertJsonPath('success', true);

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) {
            return $mail->hasTo('budi@example.com');
        });

        $this->assertDatabaseHas('password_resets', [
            'email' => 'budi@example.com',
            'channel' => 'email',
            'is_used' => false,
        ]);
    }

    public function test_alur_reset_email_lengkap_dan_token_tidak_bisa_dipakai_ulang(): void
    {
        Mail::fake();
        $user = $this->makePeserta('siti@example.com');

        $otp = null;
        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'email',
            'identifier' => 'siti@example.com',
        ])->assertOk();

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });
        $this->assertNotNull($otp);

        $wrong = $otp === '000000' ? '111111' : '000000';
        $this->postJson('/api/auth/verify-otp', [
            'channel' => 'email',
            'identifier' => 'siti@example.com',
            'otp' => $wrong,
        ])->assertStatus(422)->assertJsonPath('error.code', 'OTP_INVALID');

        $verify = $this->postJson('/api/auth/verify-otp', [
            'channel' => 'email',
            'identifier' => 'siti@example.com',
            'otp' => $otp,
        ])->assertOk();

        $token = $verify->json('data.reset_token');
        $this->assertNotEmpty($token);

        $this->postJson('/api/auth/reset-password', [
            'channel' => 'email',
            'identifier' => 'siti@example.com',
            'reset_token' => $token,
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertOk();

        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));

        // Password baru benar-benar bisa dipakai login.
        $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'PasswordBaru123',
        ])->assertOk()->assertJsonPath('success', true);

        // Token reset hangus setelah dipakai.
        $this->postJson('/api/auth/reset-password', [
            'channel' => 'email',
            'identifier' => 'siti@example.com',
            'reset_token' => $token,
            'password' => 'PasswordLain123',
            'password_confirmation' => 'PasswordLain123',
        ])->assertStatus(422)->assertJsonPath('error.code', 'INVALID_TOKEN');
    }

    public function test_otp_kedaluwarsa_ditolak(): void
    {
        $this->makePeserta('expired@example.com');

        DB::table('password_resets')->insert([
            'email' => 'expired@example.com',
            'channel' => 'email',
            'otp' => Hash::make('123456'),
            'is_used' => false,
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
            'created_at' => now()->subMinutes(10),
            'updated_at' => now()->subMinutes(10),
        ]);

        $this->postJson('/api/auth/verify-otp', [
            'channel' => 'email',
            'identifier' => 'expired@example.com',
            'otp' => '123456',
        ])->assertStatus(422)->assertJsonPath('error.code', 'OTP_EXPIRED');
    }

    public function test_whatsapp_otp_dikirim_via_provider_dan_bisa_diverifikasi(): void
    {
        config([
            'whatsapp.driver' => 'fonnte',
            'whatsapp.fonnte.token' => 'TEST-TOKEN',
        ]);
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => true, 'id' => 'ref-1'], 200),
        ]);

        $this->makePeserta('wa@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertOk()->assertJsonPath('success', true);

        $otp = null;
        Http::assertSent(function ($request) use (&$otp) {
            if (! str_contains($request->url(), 'api.fonnte.com')) {
                return false;
            }
            $message = (string) ($request['message'] ?? '');
            if (preg_match('/\b(\d{6})\b/', $message, $m)) {
                $otp = $m[1];
            }

            return $request['target'] === '628123456789';
        });
        $this->assertNotNull($otp, 'OTP WhatsApp tidak ditemukan pada payload provider.');

        $this->assertDatabaseHas('password_resets', [
            'phone' => '628123456789',
            'channel' => 'whatsapp',
            'is_used' => false,
        ]);

        $this->postJson('/api/auth/verify-otp', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'otp' => $otp,
        ])->assertOk();
    }

    public function test_whatsapp_belum_dikonfigurasi_tidak_mengaku_sukses(): void
    {
        config(['whatsapp.driver' => 'none']);
        $this->makePeserta('wakosong@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(503)->assertJsonPath('error.code', 'WHATSAPP_NOT_CONFIGURED');
    }

    public function test_whatsapp_twilio_tanpa_kredensial_tidak_mengaku_sukses(): void
    {
        config([
            'whatsapp.driver' => 'twilio',
            'services.twilio.account_sid' => '',
            'services.twilio.auth_token' => '',
            'services.twilio.whatsapp_from' => '',
            'services.twilio.verify_service_sid' => '',
        ]);
        $this->makePeserta('twilio@example.com', '628123456789');

        $service = new WhatsAppOtpService;
        $this->assertFalse($service->isConfigured());
        $this->assertFalse($service->usesTwilioVerify());

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(503)->assertJsonPath('error.code', 'WHATSAPP_NOT_CONFIGURED');
    }

    public function test_whatsapp_twilio_verify_dipakai_untuk_verifikasi(): void
    {
        config([
            'whatsapp.driver' => 'twilio',
            'services.twilio.account_sid' => 'AC-test',
            'services.twilio.auth_token' => 'token-test',
            'services.twilio.verify_service_sid' => 'VA-test',
            'services.twilio.whatsapp_from' => '',
        ]);

        $mock = \Mockery::mock(WhatsAppOtpService::class)->makePartial();
        $mock->shouldReceive('sendOtp')->once()->andReturn([
            'driver' => 'twilio_verify',
            'to' => '+628123456789',
            'status' => 'pending',
            'reference' => 'VE-test',
        ]);
        $mock->shouldReceive('isConfigured')->andReturn(true);
        $mock->shouldReceive('usesTwilioVerify')->andReturn(true);
        $mock->shouldReceive('verifyOtp')->once()->with('628123456789', '654321')->andReturn(true);
        $this->app->instance(WhatsAppOtpService::class, $mock);

        $this->makePeserta('twverify@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertOk()->assertJsonPath('data.whatsapp_driver', 'twilio_verify');

        $this->postJson('/api/auth/verify-otp', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'otp' => '654321',
        ])->assertOk()->assertJsonPath('success', true);
    }

    public function test_twilio_messaging_eksplisit_verifikasi_lokal_dan_format_e164(): void
    {
        config([
            'whatsapp.driver' => 'twilio_messaging',
            'services.twilio.account_sid' => 'AC-test',
            'services.twilio.auth_token' => 'token-test',
            'services.twilio.whatsapp_from' => 'whatsapp:+14155238886',
            'services.twilio.verify_service_sid' => '',
        ]);

        $service = new WhatsAppOtpService;

        $this->assertTrue($service->isConfigured());
        $this->assertFalse($service->usesTwilioVerify());
        $this->assertNull($service->verifyOtp('628123456789', '123456'));
        $this->assertSame('+628123456789', PhoneNumber::toE164('08123456789'));
    }

    public function test_akun_tidak_terdaftar_tidak_membocorkan_informasi(): void
    {
        Mail::fake();

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'email',
            'identifier' => 'tidakada@example.com',
        ])->assertOk()->assertJsonPath('success', true);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_resets', 0);
    }

    public function test_permintaan_otp_berulang_dibatasi(): void
    {
        Mail::fake();
        $this->makePeserta('limit@example.com');

        $status = null;
        for ($i = 0; $i < 6; $i++) {
            $status = $this->postJson('/api/auth/forgot-password', [
                'channel' => 'email',
                'identifier' => 'limit@example.com',
            ])->getStatusCode();
        }

        $this->assertSame(429, $status);
    }

    // -----------------------------------------------------------------
    // WhatsApp Cloud API (Meta)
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
            'whatsapp.meta.access_token' => 'token-uji-meta',
            'whatsapp.meta.template' => 'otp_absensi',
            'whatsapp.meta.template_lang' => 'id',
            'whatsapp.meta.template_has_button' => false,
            'whatsapp.meta.test_mode' => false,
            'whatsapp.meta.test_recipients' => [],
            'whatsapp.cloud_api' => config('whatsapp.cloud_api'),
        ], $overrides));
    }

    public function test_meta_otp_dikirim_via_cloud_api_dengan_template_dan_disimpan_sebagai_hash(): void
    {
        $this->configureMeta();

        $captured = null;
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'contacts' => [['input' => '628123456789', 'wa_id' => '628123456789']],
                'messages' => [['id' => 'wamid.TEST123', 'message_status' => 'accepted']],
            ], 200),
        ]);

        $this->makePeserta('meta@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.channel', 'whatsapp')
            ->assertJsonPath('data.whatsapp_driver', 'meta');

        Http::assertSent(function ($request) use (&$captured) {
            $captured = $request;

            return str_contains($request->url(), 'graph.facebook.com')
                && str_contains($request->url(), '/v24.0/123456789012345/messages')
                && $request['messaging_product'] === 'whatsapp'
                && $request['type'] === 'template'
                && $request['template']['name'] === 'otp_absensi'
                && $request['template']['language']['code'] === 'id'
                && $request['to'] === '628123456789';
        });

        $otp = $captured['template']['components'][0]['parameters'][0]['text'];
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

        // OTP disimpan sebagai hash, bukan plaintext.
        $row = DB::table('password_resets')
            ->where('channel', 'whatsapp')
            ->where('phone', '628123456789')
            ->orderByDesc('created_at')
            ->first();

        $this->assertNotNull($row);
        $this->assertNotSame($otp, $row->otp);
        $this->assertTrue(Hash::check($otp, $row->otp));
    }

    public function test_meta_api_gagal_tidak_mengaku_sukses(): void
    {
        $this->configureMeta();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'error' => [
                    'message' => 'Invalid parameter',
                    'type' => 'OAuthException',
                    'code' => 131009,
                    'error_subcode' => 2494010,
                ],
            ], 400),
        ]);

        $this->makePeserta('gagalmeta@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(422)->assertJsonPath('error.code', 'WHATSAPP_INVALID_NUMBER');
    }

    public function test_meta_error_provider_lain_menghasilkan_502(): void
    {
        $this->configureMeta();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'error' => ['message' => 'Service unavailable', 'code' => 2],
            ], 500),
        ]);

        $this->makePeserta('meta500@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(502)->assertJsonPath('error.code', 'WHATSAPP_PROVIDER_ERROR');
    }

    public function test_meta_tanpa_access_token_tidak_mengaku_sukses(): void
    {
        $this->configureMeta(['whatsapp.meta.access_token' => '']);

        Http::fake(['https://graph.facebook.com/*' => Http::response([], 200)]);

        $this->makePeserta('noktoken@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(503)->assertJsonPath('error.code', 'WHATSAPP_NOT_CONFIGURED');

        Http::assertNothingSent();
    }

    public function test_meta_tanpa_phone_number_id_tidak_mengaku_sukses(): void
    {
        $this->configureMeta(['whatsapp.meta.phone_number_id' => '']);

        Http::fake(['https://graph.facebook.com/*' => Http::response([], 200)]);

        $this->makePeserta('nophoneid@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(503)->assertJsonPath('error.code', 'WHATSAPP_NOT_CONFIGURED');

        Http::assertNothingSent();
    }

    public function test_meta_tanpa_template_tidak_mengaku_sukses(): void
    {
        $this->configureMeta(['whatsapp.meta.template' => '']);

        Http::fake(['https://graph.facebook.com/*' => Http::response([], 200)]);

        $this->makePeserta('notemplate@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(503)->assertJsonPath('error.code', 'WHATSAPP_NOT_CONFIGURED');

        Http::assertNothingSent();
    }

    public function test_mode_uji_menolak_nomor_bukan_penerima_uji(): void
    {
        $this->configureMeta([
            'whatsapp.meta.test_mode' => true,
            'whatsapp.meta.test_recipients' => ['628999999999'],
        ]);

        Http::fake(['https://graph.facebook.com/*' => Http::response([], 200)]);

        $this->makePeserta('uji@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertStatus(422)->assertJsonPath('error.code', 'WHATSAPP_TEST_RECIPIENT_NOT_ALLOWED');

        Http::assertNothingSent();
    }

    public function test_mode_uji_mengizinkan_penerima_uji_terdaftar(): void
    {
        $this->configureMeta([
            'whatsapp.meta.test_mode' => true,
            'whatsapp.meta.test_recipients' => ['08123456789'],
        ]);

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.TEST456']],
            ], 200),
        ]);

        $this->makePeserta('uji2@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertOk()->assertJsonPath('success', true);
    }

    public function test_otp_whatsapp_salah_dan_kedaluwarsa_ditolak(): void
    {
        $this->configureMeta();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.TEST789']],
            ], 200),
        ]);

        $this->makePeserta('salahwa@example.com', '628123456789');

        $captured = null;

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertOk();

        Http::assertSent(function ($request) use (&$captured) {
            $captured = $request;

            return true;
        });

        $otp = $captured['template']['components'][0]['parameters'][0]['text'];

        $this->postJson('/api/auth/verify-otp', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'otp' => $otp === '000000' ? '111111' : '000000',
        ])->assertStatus(422)->assertJsonPath('error.code', 'OTP_INVALID');

        // Baris OTP lama dibuat kedaluwarsa -> ditolak.
        DB::table('password_resets')
            ->where('channel', 'whatsapp')
            ->where('phone', '628123456789')
            ->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/api/auth/verify-otp', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'otp' => $otp,
        ])->assertStatus(422)->assertJsonPath('error.code', 'OTP_EXPIRED');
    }

    public function test_password_berhasil_diubah_setelah_otp_whatsapp_benar(): void
    {
        $this->configureMeta();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.TEST999']],
            ], 200),
        ]);

        $user = $this->makePeserta('gantiwa@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertOk();

        $captured = null;
        Http::assertSent(function ($request) use (&$captured) {
            $captured = $request;

            return true;
        });

        $otp = $captured['template']['components'][0]['parameters'][0]['text'];

        $verify = $this->postJson('/api/auth/verify-otp', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'otp' => $otp,
        ])->assertOk();

        $token = $verify->json('data.reset_token');
        $this->assertNotEmpty($token);

        $this->postJson('/api/auth/reset-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'reset_token' => $token,
            'password' => 'PasswordBaruWA123',
            'password_confirmation' => 'PasswordBaruWA123',
        ])->assertOk();

        $this->assertTrue(Hash::check('PasswordBaruWA123', $user->fresh()->password));

        $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'PasswordBaruWA123',
        ])->assertOk()->assertJsonPath('success', true);

        // Token reset tidak bisa dipakai ulang.
        $this->postJson('/api/auth/reset-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'reset_token' => $token,
            'password' => 'PasswordLainWA123',
            'password_confirmation' => 'PasswordLainWA123',
        ])->assertStatus(422)->assertJsonPath('error.code', 'INVALID_TOKEN');
    }

    public function test_batas_percobaan_otp_whatsapp_dihormati(): void
    {
        $this->configureMeta();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.TESTLIMIT']],
            ], 200),
        ]);

        $this->makePeserta('limitwa@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
        ])->assertOk();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/verify-otp', [
                'channel' => 'whatsapp',
                'identifier' => '08123456789',
                'otp' => '000000',
            ])->assertStatus(422)->assertJsonPath('error.code', 'OTP_INVALID');
        }

        $this->postJson('/api/auth/verify-otp', [
            'channel' => 'whatsapp',
            'identifier' => '08123456789',
            'otp' => '000000',
        ])->assertStatus(429)->assertJsonPath('error.code', 'OTP_TOO_MANY_ATTEMPTS');
    }

    public function test_rate_limit_forgot_password_tercapai(): void
    {
        $this->configureMeta();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.TESTRL']],
            ], 200),
        ]);

        $this->makePeserta('rlwa@example.com', '628123456789');

        $status = null;
        for ($i = 0; $i < 6; $i++) {
            $status = $this->postJson('/api/auth/forgot-password', [
                'channel' => 'whatsapp',
                'identifier' => '08123456789',
            ])->getStatusCode();
        }

        $this->assertSame(429, $status);
    }

    public function test_fitur_email_tetap_berfungsi_saat_driver_meta_aktif(): void
    {
        $this->configureMeta();
        Mail::fake();

        $user = $this->makePeserta('emailtetap@example.com', '628123456789');

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'email',
            'identifier' => 'emailtetap@example.com',
        ])->assertOk()->assertJsonPath('data.channel', 'email');

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) {
            return $mail->hasTo('emailtetap@example.com');
        });

        Http::assertNothingSent();
    }

    public function test_nomor_whatsapp_tidak_terdaftar_tidak_membocorkan_ketersediaan(): void
    {
        $this->configureMeta();

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.TESTANTI']],
            ], 200),
        ]);

        $this->postJson('/api/auth/forgot-password', [
            'channel' => 'whatsapp',
            'identifier' => '081299999999',
        ])->assertOk()->assertJsonPath('success', true);

        Http::assertNothingSent();
        $this->assertDatabaseCount('password_resets', 0);
    }
}
