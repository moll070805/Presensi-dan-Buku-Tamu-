<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\SmtpNotConfiguredException;
use App\Exceptions\WhatsAppException;
use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\User;
use App\Rules\IndonesianPhone;
use App\Services\UserAccountNotificationService;
use App\Services\WhatsAppOtpService;
use App\Support\LoginRedirect;
use App\Support\PhoneNumber;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public function __construct(
        protected UserAccountNotificationService $accountNotification,
    ) {}

    public function sendOtp(Request $request): JsonResponse
    {
        [$channel, $identifier] = $this->parseInput($request);

        try {
            // Cek kesiapan provider SEBELUM mencari akun. Kalau tidak, perbedaan
            // respons (503 vs 200) bisa membocorkan apakah nomor terdaftar.
            if ($channel === self::CHANNEL_WHATSAPP) {
                $this->assertWhatsAppReady($identifier);
            }

            $user = $this->resolveUser($channel, $identifier);

            // Anti-enumerasi: jangan bocorkan apakah akun terdaftar.
            if (! $user || ! $user->is_active) {
                return response()->json([
                    'success' => true,
                    'data' => $this->genericData($channel, $identifier),
                    'message' => $this->genericMessage($channel, $identifier),
                ]);
            }

            // Twilio Verify membuat & memverifikasi kodenya sendiri; driver lain
            // (termasuk Meta Cloud API) memakai OTP lokal yang di-hash.
            $providerOtp = $channel === self::CHANNEL_WHATSAPP && $this->whatsapp()->usesTwilioVerify();

            $ttl = $providerOtp
                ? (int) config('otp.verify_ttl_minutes', 10)
                : (int) config('otp.ttl_minutes', 5);

            $otp = $providerOtp ? '' : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Simpan OTP ke database terlebih dahulu; jika gagal, jangan kirim OTP.
            $this->storeOtp($channel, $identifier, $otp, now()->addMinutes($ttl), $user);

            try {
                $meta = $channel === self::CHANNEL_WHATSAPP
                    ? $this->deliverViaWhatsApp($user, $identifier, $otp)
                    : $this->deliverViaEmail($user, $identifier, $otp, $ttl);
            } catch (\Throwable $e) {
                // Jangan pernah mencatat OTP. Cukup catat jenis kegagalan.
                Log::error('[LupaPassword] gagal mengirim OTP', [
                    'channel' => $channel,
                    'category' => $e instanceof WhatsAppException ? $e->errorCode : 'delivery_error',
                    'error_class' => $e::class,
                ]);

                return $this->deliveryErrorResponse($e, $channel);
            }

            $data = array_merge($this->genericData($channel, $identifier), [
                'expires_in' => $ttl * 60,
                'whatsapp_status' => $channel === self::CHANNEL_WHATSAPP ? ($meta['whatsapp'] ?? 'accepted_by_provider') : null,
            ], $meta);

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => $this->genericMessage($channel, $identifier),
            ]);
        } catch (\Throwable $e) {
            if ($e instanceof WhatsAppException) {
                return $this->deliveryErrorResponse($e, $channel);
            }

            $databaseFailure = $e instanceof QueryException;
            Log::error('[LupaPassword] sendOtp error', [
                'channel' => $channel ?? null,
                'category' => $databaseFailure ? 'otp_database_error' : 'otp_processing_error',
                'error_class' => $e::class,
            ]);

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => $databaseFailure ? 'OTP_DATABASE_ERROR' : 'SEND_OTP_FAILED',
                    'message' => $databaseFailure
                        ? 'Permintaan pemulihan password belum dapat diproses. Silakan coba lagi nanti.'
                        : 'Tidak dapat memproses permintaan. Coba lagi.',
                ],
            ], $databaseFailure ? 503 : 500);
        }
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $channel = $this->parseChannel($request);
        $identifier = $this->resolveIdentifierForVerify($request, $channel);

        try {
            $validated = $request->validate([
                'otp' => 'required|string|size:6',
            ]);
        } catch (ValidationException $e) {
            throw $e;
        }

        try {
            return DB::transaction(function () use ($channel, $identifier, $validated) {
                // Kunci baris untuk mencegah percobaan paralel menembus batas attempts.
                $row = $this->activeRow($channel, $identifier, true);

                if (! $row) {
                    return response()->json([
                        'success' => false,
                        'error' => [
                            'code' => 'OTP_EXPIRED',
                            'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
                        ],
                    ], 422);
                }

                if ((int) $row->attempts >= (int) config('otp.max_attempts', 5)) {
                    DB::table('password_resets')->where('id', $row->id)->update(['is_used' => true, 'updated_at' => now()]);

                    return response()->json([
                        'success' => false,
                        'error' => [
                            'code' => 'OTP_TOO_MANY_ATTEMPTS',
                            'message' => 'Terlalu banyak percobaan. Silakan minta kode OTP baru.',
                        ],
                    ], 429);
                }

                if (! $this->otpMatches($channel, $validated['otp'], $row)) {
                    DB::table('password_resets')->where('id', $row->id)->update([
                        'attempts' => (int) $row->attempts + 1,
                        'updated_at' => now(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'error' => [
                            'code' => 'OTP_INVALID',
                            'message' => 'Kode OTP salah.',
                        ],
                    ], 422);
                }

                $token = bin2hex(random_bytes(32));

                DB::table('password_resets')
                    ->where('channel', $channel)
                    ->where($this->identifierColumn($channel), $identifier)
                    ->where('is_used', false)
                    ->update(['is_used' => true, 'updated_at' => now()]);

                $user = $this->resolveUser($channel, $identifier);

                $insert = [
                    'otp' => Hash::make($token),
                    'channel' => $channel,
                    'is_used' => false,
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes((int) config('otp.reset_ttl_minutes', 15)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $insert[$this->identifierColumn($channel)] = $identifier;
                if ($user?->email) {
                    $insert['email'] = $user->email;
                }

                DB::table('password_resets')->insert($insert);

                return response()->json([
                    'success' => true,
                    'data' => [
                        'reset_token' => $token,
                        'expires_in' => (int) config('otp.reset_ttl_minutes', 15) * 60,
                    ],
                    'message' => 'Verifikasi berhasil. Silakan atur password baru.',
                ]);
            });
        } catch (\Exception $e) {
            Log::error('[LupaPassword] verifyOtp error', ['channel' => $channel, 'error_class' => $e::class]);

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VERIFY_OTP_FAILED',
                    'message' => 'Terjadi kesalahan saat verifikasi. Coba lagi.',
                ],
            ], 500);
        }
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $channel = $this->parseChannel($request);
        $identifier = $this->resolveIdentifierForVerify($request, $channel);

        try {
            $validated = $request->validate([
                'reset_token' => 'required|string',
                'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
            ]);
        } catch (ValidationException $e) {
            throw $e;
        }

        try {
            $resetUser = null;

            DB::transaction(function () use ($channel, $identifier, $validated, &$resetUser) {
                $user = $this->resolveUser($channel, $identifier);

                if (! $user) {
                    throw new class('Token reset tidak valid atau sudah kedaluwarsa.') extends \Exception
                    {
                        public int $status = 422;

                        public string $errorCode = 'INVALID_TOKEN';
                    };
                }

                // Kunci baris token agar tidak dapat digunakan dua kali secara bersamaan.
                $row = DB::table('password_resets')
                    ->where('channel', $channel)
                    ->where($this->identifierColumn($channel), $identifier)
                    ->where('is_used', false)
                    ->where('expires_at', '>', now())
                    ->orderByDesc('created_at')
                    ->lockForUpdate()
                    ->first();

                if (! $row || ! Hash::check($validated['reset_token'], $row->otp)) {
                    throw new class('Token reset tidak valid atau sudah kedaluwarsa.') extends \Exception
                    {
                        public int $status = 422;

                        public string $errorCode = 'INVALID_TOKEN';
                    };
                }

                $user->update(['password' => Hash::make($validated['password'])]);

                DB::table('password_resets')
                    ->where('channel', $channel)
                    ->where($this->identifierColumn($channel), $identifier)
                    ->update(['is_used' => true, 'updated_at' => now()]);

                $resetUser = $user;
            });

            // Notifikasi dikirim setelah transaksi commit; kegagalan kirim tidak membatalkan reset.
            if ($resetUser) {
                try {
                    $this->accountNotification->sendPasswordChanged($resetUser);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            // Role berasal dari akun terverifikasi di database (bukan input pengguna);
            // URL sukses ditandatangani agar konteks role tidak dapat dipalsukan.
            $redirectUrl = URL::signedRoute('password.success', [
                'role' => $resetUser?->role,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil diubah. Silakan login dengan password baru.',
                'data' => [
                    'redirect_url' => $redirectUrl,
                    'login_url' => LoginRedirect::forRole($resetUser?->role),
                ],
            ]);
        } catch (\Exception $e) {
            $status = isset($e->status) ? (int) $e->status : 500;

            if ($status >= 500) {
                Log::error('[LupaPassword] resetPassword error', ['channel' => $channel, 'error_class' => $e::class]);
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => $e->errorCode ?? 'RESET_PASSWORD_FAILED',
                    'message' => $status >= 500 ? 'Terjadi kesalahan saat menyimpan password. Coba lagi.' : $e->getMessage(),
                ],
            ], $status);
        }
    }

    public function success(Request $request): View
    {
        // Route ini dilindungi middleware `signed`, jadi role pada query
        // hanya dapat berasal dari redirect_url yang diterbitkan backend
        // setelah reset password berhasil. Validasi ulang terhadap daftar
        // role yang dikenal sebelum dipakai untuk tombol login.
        $allowedRoles = ['admin', 'pembimbing', 'kabid', 'petugas', 'peserta'];
        $role = (string) $request->query('role', '');
        $loginUrl = LoginRedirect::forRole(in_array($role, $allowedRoles, true) ? $role : null);

        return view('auth.reset-success', [
            'loginUrl' => $loginUrl,
            'loginLabel' => LoginRedirect::labelForRole(in_array($role, $allowedRoles, true) ? $role : null),
        ]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        return $this->sendOtp($request);
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    /**
     * Kolom penanda akun pada tabel password_resets.
     */
    private function identifierColumn(string $channel): string
    {
        return $channel === self::CHANNEL_WHATSAPP ? 'phone' : 'email';
    }

    /**
     * @return array{0:string,1:string}
     */
    private function parseInput(Request $request): array
    {
        $channel = $this->parseChannel($request);

        $raw = $request->input('identifier', $request->input('email', $request->input('phone')));

        if ($channel === self::CHANNEL_WHATSAPP) {
            $validated = validator(['identifier' => $raw], [
                'identifier' => ['required', 'string', new IndonesianPhone],
            ], [], ['identifier' => 'nomor WhatsApp'])->validate();

            return [$channel, (string) PhoneNumber::normalize($validated['identifier'])];
        }

        $validated = validator(['identifier' => $raw], [
            'identifier' => ['required', 'email', 'max:100'],
        ], [], ['identifier' => 'email'])->validate();

        return [$channel, strtolower(trim($validated['identifier']))];
    }

    private function parseChannel(Request $request): string
    {
        $channel = strtolower(trim((string) $request->input('channel', self::CHANNEL_EMAIL)));

        if (! in_array($channel, [self::CHANNEL_EMAIL, self::CHANNEL_WHATSAPP], true)) {
            throw ValidationException::withMessages([
                'channel' => 'Metode pemulihan harus "email" atau "whatsapp".',
            ]);
        }

        return $channel;
    }

    private function resolveIdentifierForVerify(Request $request, string $channel): string
    {
        $raw = trim((string) $request->input('identifier', $request->input('email', $request->input('phone', ''))));

        if ($channel === self::CHANNEL_WHATSAPP) {
            return (string) (PhoneNumber::normalize($raw) ?? '');
        }

        return strtolower($raw);
    }

    private function resolveUser(string $channel, string $identifier): ?User
    {
        if ($identifier === '') {
            return null;
        }

        if ($channel === self::CHANNEL_WHATSAPP) {
            $user = $this->findUserByPhone($identifier);

            if (! $user) {
                return null;
            }

            // Hanya peran yang diizinkan (default: peserta) boleh memakai
            // pemulihan lewat WhatsApp.
            $roles = (array) config('otp.whatsapp_roles', ['peserta']);
            if ($roles !== [] && ! in_array((string) $user->role, $roles, true)) {
                return null;
            }

            return $user;
        }

        return User::query()->where('email', $identifier)->first();
    }

    /**
     * Cari user berdasarkan nomor HP. Nomor pada DB bisa varied (08...,
     * 62..., +62...), jadi dinormalisasi dulu sebelum dibandingkan.
     *
     * Jika nomor yang sama terdaftar pada lebih dari satu akun aktif,
     * kembalikan null (tolak aman) — jangan memilih akun pertama.
     */
    private function findUserByPhone(string $normalized): ?User
    {
        $candidates = User::query()
            ->whereNotNull('no_telp')
            ->where('no_telp', '!=', '')
            ->get(['id', 'no_telp', 'role', 'is_active']);

        $matching = $candidates->filter(
            fn ($candidate) => PhoneNumber::normalize($candidate->no_telp) === $normalized
        );

        if ($matching->isEmpty()) {
            return null;
        }

        $active = $matching->filter(fn ($candidate) => ! empty($candidate->is_active));

        // Nomor dipakai oleh lebih dari satu akun aktif: tolak agar reset
        // tidak terikat ke akun yang salah.
        if ($active->count() > 1) {
            return null;
        }

        $chosen = $active->first() ?? $matching->first();

        return User::query()->where('id', $chosen->id)->first();
    }

    private function storeOtp(string $channel, string $identifier, string $otp, $expiresAt, ?User $user = null): void
    {
        $column = $this->identifierColumn($channel);

        DB::table('password_resets')
            ->where('channel', $channel)
            ->where($column, $identifier)
            ->where('is_used', false)
            ->update(['is_used' => true, 'updated_at' => now()]);

        $insert = [
            'otp' => Hash::make($otp !== '' ? $otp : Str::random(40)),
            'channel' => $channel,
            'is_used' => false,
            'attempts' => 0,
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $insert[$column] = $identifier;

        if ($user?->email) {
            $insert['email'] = $user->email;
        }

        DB::table('password_resets')->insert($insert);
    }

    private function otpMatches(string $channel, string $otp, object $row): bool
    {
        if ($channel === self::CHANNEL_WHATSAPP) {
            $service = $this->whatsapp();

            if ($service->usesTwilioVerify()) {
                $result = $service->verifyOtp((string) $row->phone, $otp);

                return $result === true;
            }
        }

        return Hash::check($otp, $row->otp);
    }

    private function activeRow(string $channel, string $identifier, bool $lock = false): ?object
    {
        if ($identifier === '') {
            return null;
        }

        $query = DB::table('password_resets')
            ->where('channel', $channel)
            ->where($this->identifierColumn($channel), $identifier)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->orderByDesc('created_at');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * Pastikan provider WhatsApp siap dipakai. Dipanggil SEBELUM lookup akun
     * supaya status konfigurasi tidak membocorkan keberadaan nomor.
     */
    private function assertWhatsAppReady(string $phone): void
    {
        $service = $this->whatsapp();

        if (! $service->isConfigured()) {
            throw new WhatsAppException(
                'Provider WhatsApp belum dikonfigurasi. '.$this->whatsappSetupHint($service),
                WhatsAppException::NOT_CONFIGURED
            );
        }

        if ($service->metaTestModeEnabled()
            && in_array($service->driver(), ['meta', 'cloud_api'], true)
            && ! $service->isAllowedMetaTestRecipient($phone)) {
            throw new WhatsAppException(
                'Nomor tujuan belum terdaftar sebagai penerima uji Meta. Tambahkan nomor ini ke WHATSAPP_TEST_RECIPIENTS di .env '
                .'(mode uji gratis) atau set WHATSAPP_TEST_MODE=false bila sudah memakai nomor produksi.',
                WhatsAppException::TEST_RECIPIENT_NOT_ALLOWED
            );
        }
    }

    private function whatsappSetupHint(WhatsAppOtpService $service): string
    {
        if (in_array($service->driver(), ['meta', 'cloud_api'], true)) {
            $missing = $service->metaMissingKeys();

            return 'Isi di .env: '.implode(', ', $missing).'. '
                .'Ambil Phone Number ID, access token, dan template OTP di dashboard Meta (WhatsApp > API Setup > Message Templates), '
                .'lalu jalankan: php artisan optimize:clear.';
        }

        return 'Atur WHATSAPP_DRIVER dan kredensial provider di .env, lalu jalankan: php artisan optimize:clear.';
    }

    /**
     * @return array<string,mixed>
     */
    private function deliverViaEmail(User $user, string $identifier, string $otp, int $ttl): array
    {
        $name = $user->nama_lengkap ?: $user->username;

        $mailer = (string) config('mail.default', 'log');

        // Bila memakai SMTP, pastikan kredensial benar-benar terisi. Jangan
        // mengembalikan sukses palsu maupun diam-diam menulis OTP ke log.
        if ($mailer === 'smtp') {
            $missing = [];
            if (! $this->filled(config('mail.mailers.smtp.host'))) {
                $missing[] = 'MAIL_HOST';
            }
            if (! $this->filled(config('mail.mailers.smtp.username'))) {
                $missing[] = 'MAIL_USERNAME';
            }
            if (! $this->filled(config('mail.mailers.smtp.password'))) {
                $missing[] = 'MAIL_PASSWORD';
            }
            $from = (string) config('mail.from.address', '');
            if (! $this->filled($from) || str_ends_with(strtolower($from), '@example.com')) {
                $missing[] = 'MAIL_FROM_ADDRESS';
            }
            if ($missing) {
                throw new SmtpNotConfiguredException($missing);
            }
        }

        Mail::to($identifier)->send(new OtpMail($otp, $name, $ttl, 'reset password'));

        if ($mailer === 'log') {
            return [
                'mailer' => 'log',
                'smtp_configured' => false,
                'warning' => 'MAIL_MAILER masih "log": email TIDAK benar-benar terkirim ke inbox. Isi SMTP di .env untuk pengiriman nyata.',
            ];
        }

        return [
            'mailer' => $mailer,
            'smtp_configured' => $mailer === 'smtp',
            'delivery' => 'accepted_by_mail_server',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function deliverViaWhatsApp(User $user, string $phone, string $otp): array
    {
        $service = $this->whatsapp();

        $result = $service->sendOtp($phone, $otp, $user->nama_lengkap ?: $user->username);

        return [
            'whatsapp_driver' => (string) ($result['driver'] ?? $service->driver()),
            'delivery' => 'accepted_by_provider',
        ];
    }

    private function whatsapp(): WhatsAppOtpService
    {
        return app(WhatsAppOtpService::class);
    }

    private function filled($value): bool
    {
        return is_string($value) ? trim($value) !== '' : ! empty($value);
    }

    private function deliveryErrorResponse(\Throwable $e, string $channel): JsonResponse
    {
        if ($e instanceof WhatsAppException) {
            $status = match ($e->errorCode) {
                WhatsAppException::NOT_CONFIGURED => 503,
                WhatsAppException::INVALID_NUMBER, WhatsAppException::TEST_RECIPIENT_NOT_ALLOWED => 422,
                default => 502,
            };

            $message = $e->getMessage();
            if ($e->errorCode === WhatsAppException::NOT_CONFIGURED) {
                $message = 'Provider WhatsApp belum dikonfigurasi. Periksa FONNTE_TOKEN di .env.';
            } elseif ($e->errorCode === WhatsAppException::INVALID_NUMBER) {
                $message = 'Nomor WhatsApp tidak terdaftar atau format tidak valid.';
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => $e->errorCode,
                    'message' => $message,
                ],
            ], $status);
        }

        if ($e instanceof SmtpNotConfiguredException) {
            $hint = ' Isi MAIL_PASSWORD dengan Sandi Aplikasi Google 16 karakter (https://myaccount.google.com/apppasswords) dari akun yang sama dengan MAIL_USERNAME.';

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'EMAIL_NOT_CONFIGURED',
                    'message' => 'Email belum dikonfigurasi. Isi '.implode(', ', $e->missing).' di file .env lalu jalankan: php artisan optimize:clear.'.$hint,
                ],
            ], 503);
        }

        return response()->json([
            'success' => false,
            'error' => [
                'code' => $channel === self::CHANNEL_WHATSAPP ? 'WHATSAPP_FAILED' : 'EMAIL_FAILED',
                'message' => $channel === self::CHANNEL_WHATSAPP
                    ? 'Gagal mengirim OTP WhatsApp. Periksa log server (storage/logs/laravel.log) untuk detail error provider.'
                    : 'Gagal mengirim email OTP. Periksa log server (storage/logs/laravel.log) untuk detail error SMTP.',
            ],
        ], 500);
    }

    /**
     * @return array<string,mixed>
     */
    private function genericData(string $channel, string $identifier): array
    {
        return [
            'channel' => $channel,
            'target_masked' => $this->maskIdentifier($channel, $identifier),
        ];
    }

    private function genericMessage(string $channel, string $identifier): string
    {
        return 'Jika data terdaftar, kode OTP telah dikirim ke '.$this->maskIdentifier($channel, $identifier).'.';
    }

    private function maskIdentifier(string $channel, string $identifier): string
    {
        if ($channel === self::CHANNEL_WHATSAPP) {
            return PhoneNumber::mask($identifier);
        }

        return $this->maskEmail($identifier);
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }

        $username = $parts[0];
        $domain = $parts[1];

        if (strlen($username) <= 3) {
            $masked = substr($username, 0, 1).str_repeat('*', max(0, strlen($username) - 1));
        } else {
            $masked = substr($username, 0, 2).str_repeat('*', max(0, strlen($username) - 3)).substr($username, -1);
        }

        return $masked.'@'.$domain;
    }
}
