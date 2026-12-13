<?php

namespace Tests\Unit;

use App\Mail\PasswordChangedMail;
use App\Mail\UserAccountCreatedMail;
use App\Models\User;
use App\Services\UserAccountNotificationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserAccountNotificationServiceTest extends TestCase
{
    private function user(): User
    {
        $user = new User;
        $user->id = 'user-test';
        $user->nama_lengkap = 'Pengguna Uji';
        $user->username = 'pengguna.uji';
        $user->email = 'uji@example.com';
        $user->no_telp = '08123456789';
        $user->role = User::ROLE_PEMBIMBING;
        $user->is_active = true;
        $user->created_at = now();

        return $user;
    }

    public function test_notifikasi_pembuatan_akun_mengirim_email_dan_fonnte(): void
    {
        Mail::fake();
        config([
            'services.fonnte.token' => 'token-test',
            'services.fonnte.base_url' => 'https://api.fonnte.test',
            'services.fonnte.timeout' => 15,
            'app.url' => 'https://absensi.test',
        ]);
        Http::fake(['https://api.fonnte.test/send' => Http::response(['status' => true, 'id' => 'ref'], 200)]);

        $result = (new UserAccountNotificationService)->sendCreated($this->user(), 'PasswordAwal123!', true, true);

        $this->assertSame('accepted_by_mailer', $result['email']);
        $this->assertSame('accepted_by_provider', $result['whatsapp']);
        Mail::assertSent(UserAccountCreatedMail::class, fn ($mail) => $mail->hasTo('uji@example.com') && $mail->account['password'] === 'PasswordAwal123!');
        Http::assertSent(fn ($request) => $request->url() === 'https://api.fonnte.test/send'
            && $request->header('Authorization')[0] === 'token-test'
            && $request['target'] === '628123456789'
            && ! str_contains((string) $request['message'], 'PasswordAwal123!'));
    }

    public function test_notifikasi_perubahan_password_tidak_memuat_password(): void
    {
        Mail::fake();
        config(['services.fonnte.token' => '']);

        $result = (new UserAccountNotificationService)->sendPasswordChanged($this->user());

        $this->assertSame('accepted_by_mailer', $result['email']);
        Mail::assertSent(PasswordChangedMail::class, function ($mail): bool {
            return $mail->hasTo('uji@example.com') && ! str_contains(serialize($mail->account), 'Password');
        });
    }
}
