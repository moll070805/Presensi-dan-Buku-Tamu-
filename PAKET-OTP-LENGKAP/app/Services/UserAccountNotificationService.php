<?php

namespace App\Services;

use App\Mail\PasswordChangedMail;
use App\Mail\UserAccountCreatedMail;
use App\Models\NotificationLog;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserAccountNotificationService
{
    public function sendCreated(User $user, string $plainPassword, bool $email = true, bool $whatsapp = true): array
    {
        $account = $this->accountData($user, $plainPassword);
        $result = ['email' => 'not_requested', 'whatsapp' => 'not_requested'];

        if ($email && filled($user->email)) {
            try {
                Mail::to($user->email)->send(new UserAccountCreatedMail($account));
                $result['email'] = 'accepted_by_mailer';
                $this->log($user, 'email', 'accepted_by_mailer');
            } catch (\Throwable $e) {
                $result['email'] = 'failed';
                $this->log($user, 'email', 'failed', $e->getMessage());
                Log::warning('[AccountNotification] email failed', ['category' => 'email_error', 'error_class' => $e::class]);
            }
        }

        if ($whatsapp) {
            $token = trim((string) config('services.fonnte.token', ''));
            if ($account['phone'] === null) {
                $this->log($user, 'whatsapp', 'notification_skipped', 'phone_null');
                $result['whatsapp'] = 'skipped_phone_null';
            } elseif ($token === '') {
                $this->log($user, 'whatsapp', 'notification_skipped', 'driver_not_configured');
                $result['whatsapp'] = 'skipped_driver_not_configured';
            } else {
                $this->log($user, 'whatsapp', 'notification_started');
                $this->log($user, 'whatsapp', 'recipient_validated', null, ['phone' => PhoneNumber::mask($account['phone'])]);
                try {
                    $this->log($user, 'whatsapp', 'fonnte_request_started', null, ['phone' => PhoneNumber::mask($account['phone'])]);
                    $result['whatsapp'] = $this->sendWhatsApp($account, $user);
                    $this->log($user, 'whatsapp', 'whatsapp_notification_accepted');
                } catch (\Throwable $e) {
                    $result['whatsapp'] = 'failed';
                    $this->log($user, 'whatsapp', 'whatsapp_notification_failed', $e->getMessage());
                    Log::warning('[AccountNotification] whatsapp failed', ['category' => 'whatsapp_error', 'error_class' => $e::class, 'phone' => PhoneNumber::mask($account['phone'])]);
                }
            }
        } else {
            $this->log($user, 'whatsapp', 'notification_skipped', 'whatsapp_disabled');
            $result['whatsapp'] = 'skipped_whatsapp_disabled';
        }

        return $result;
    }

    public function sendPasswordChanged(User $user): array
    {
        $account = [
            'name' => $user->nama_lengkap ?: $user->username,
            'username' => $user->username,
            'role_label' => ucfirst((string) $user->role),
            'phone' => PhoneNumber::normalize($user->no_telp),
            'changed_at' => now()->format('d/m/Y H:i').' WIB',
        ];
        $result = ['email' => 'not_requested', 'whatsapp' => 'not_requested'];
        if (filled($user->email)) {
            try {
                Mail::to($user->email)->send(new PasswordChangedMail($account));
                $result['email'] = 'accepted_by_mailer';
            } catch (\Throwable $e) {
                Log::warning('[AccountNotification] password email failed', ['error_class' => $e::class]);
                $result['email'] = 'failed';
            }
        }
        if ($account['phone']) {
            try {
                $result['whatsapp'] = $this->sendPasswordChangedWhatsApp($account);
            } catch (\Throwable $e) {
                Log::warning('[AccountNotification] password whatsapp failed', ['error_class' => $e::class, 'phone' => PhoneNumber::mask($account['phone'])]);
                $result['whatsapp'] = 'failed';
            }
        }

        return $result;
    }

    private function sendPasswordChangedWhatsApp(array $account): string
    {
        $token = trim((string) config('services.fonnte.token', ''));
        if ($token === '') {
            return 'not_configured';
        }
        $message = "DISKOMINSA ACEH\n\nPassword akun Anda berhasil diubah.\nUsername: {$account['username']}\nRole: {$account['role_label']}\nWaktu: {$account['changed_at']}\n\nJika bukan Anda, hubungi Administrator.";
        $response = Http::timeout((int) config('services.fonnte.timeout', 15))->withHeaders(['Authorization' => $token])->asForm()->post(rtrim((string) config('services.fonnte.base_url', 'https://api.fonnte.com'), '/').'/send', ['target' => $account['phone'], 'message' => $message, 'countryCode' => (string) config('whatsapp.fonnte.country_code', '62')]);
        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || ($json['status'] ?? false) !== true) {
            throw new \RuntimeException('Fonnte rejected password notification.');
        }

        return 'accepted_by_provider';
    }

    private function sendWhatsApp(array $account, User $user): string
    {
        $token = trim((string) config('services.fonnte.token', ''));
        if ($token === '') {
            return 'not_configured';
        }

        $email = $account['email'] ?: '-';
        $message = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\n"
            ."Kami informasikan bahwa akun Anda pada Aplikasi Absensi Peserta Magang Diskominsa Aceh telah berhasil dibuat.\n\n"
            ."Silakan periksa informasi akun selengkapnya melalui email yang telah Anda daftarkan:\n\n"
            ."{$email}\n\n"
            ."Terima kasih.\n\n"
            ."Wassalamu'alaikum Warahmatullahi Wabarakatuh.\n\n"
            ."Hormat kami,\n\n"
            ."*Admin*\n"
            .'*Aplikasi Absensi Diskominsa Aceh*';

        $response = Http::timeout((int) config('services.fonnte.timeout', 15))
            ->withHeaders(['Authorization' => $token])
            ->asForm()
            ->post(rtrim((string) config('services.fonnte.base_url', 'https://api.fonnte.com'), '/').'/send', [
                'target' => $account['phone'],
                'message' => $message,
                'countryCode' => (string) config('whatsapp.fonnte.country_code', '62'),
            ]);
        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || ($json['status'] ?? false) !== true) {
            $providerMsg = is_array($json) ? json_encode(array_slice($json, 0, 3)) : (string) $response->body();
            throw new \RuntimeException('Fonnte rejected account notification: '.$providerMsg);
        }

        return 'accepted_by_provider';
    }

    private function accountData(User $user, string $plainPassword): array
    {
        return [
            'name' => $user->nama_lengkap ?: $user->username,
            'username' => $user->username,
            'role_label' => ucfirst((string) $user->role),
            'email' => $user->email,
            'phone' => PhoneNumber::normalize($user->no_telp),
            'password' => $plainPassword,
            'login_url' => rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/').'/login-admin',
        ];
    }

    private function log(User $user, string $channel, string $status, ?string $error = null, array $data = []): void
    {
        $logData = array_merge([
            'user_id' => $user->id,
            'role' => $user->role,
            'channel' => $channel,
            'status' => $status,
            'reason' => $status === 'notification_skipped' ? $error : null,
        ], $data);
        Log::info('[AccountNotification] '.str_replace('_', ' ', ucwords($channel)).' -> '.$status, $logData);

        try {
            NotificationLog::create([
                'notif_id' => Str::uuid(),
                'user_id' => $user->id,
                'role' => $user->role,
                'channel' => $channel,
                'status' => $status,
                'error' => $error ? Str::limit($error, 500) : null,
                'attempts' => 1,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[AccountNotification] log failed', ['error_class' => $e::class]);
        }
    }
}
