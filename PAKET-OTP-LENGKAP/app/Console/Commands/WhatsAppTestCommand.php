<?php

namespace App\Console\Commands;

use App\Exceptions\WhatsAppException;
use App\Services\WhatsAppOtpService;
use App\Support\PhoneNumber;
use Illuminate\Console\Command;

class WhatsAppTestCommand extends Command
{
    protected $signature = 'whatsapp:test
        {phone : Nomor tujuan format Indonesia (0812..., 62812..., atau +62812...)}
        {--code= : Bila diisi, uji Verification Check (Twilio Verify) alih-alih mengirim kode baru}';

    protected $description = 'Uji pengiriman/verifikasi OTP WhatsApp lewat provider (tidak menyentuh data peserta)';

    public function handle(WhatsAppOtpService $whatsapp): int
    {
        $phone = (string) $this->argument('phone');

        if (! PhoneNumber::isMobile($phone) && ! PhoneNumber::isValid($phone)) {
            $this->error('Nomor tidak valid. Contoh: 081234567890 (nomor HP Indonesia).');

            return self::FAILURE;
        }

        $this->line('Driver    : '.$whatsapp->driver());
        $this->line('Mode      : '.($whatsapp->usesTwilioVerify() ? 'Twilio Verify (WhatsApp)' : $whatsapp->driver()));
        $this->line('Tujuan    : '.PhoneNumber::mask($phone).' -> '.PhoneNumber::toE164($phone));
        $this->line('Terpasang : '.($whatsapp->isConfigured() ? 'ya' : 'BELUM LENGKAP'));

        if (in_array($whatsapp->driver(), ['meta', 'cloud_api'], true)) {
            $this->line('Mode uji  : '.($whatsapp->metaTestModeEnabled() ? 'AKTIF (hanya penerima uji Meta)' : 'NONAKTIF (nomor produksi)'));
            $this->line('Endpoint  : '.$whatsapp->metaMessagesUrl());
            $this->line('Template  : '.((string) config('whatsapp.meta.template') ?: 'BELUM DIISI'));
            $this->line('Diterima : '.($whatsapp->isAllowedMetaTestRecipient($phone) ? 'ya' : 'BELUM (tambahkan ke WHATSAPP_TEST_RECIPIENTS)'));
        }

        $this->newLine();

        if (! $whatsapp->isConfigured()) {
            $this->error($whatsapp->driver() === 'fonnte'
                ? 'Layanan WhatsApp Fonnte belum dikonfigurasi. Isi FONNTE_TOKEN di .env.'
                : 'Provider WhatsApp belum dikonfigurasi lengkap.');

            if (in_array($whatsapp->driver(), ['meta', 'cloud_api'], true)) {
                $this->line('Isi di .env: '.implode(', ', $whatsapp->metaMissingKeys()));
                $this->line('Ambil Phone Number ID & access token di dashboard Meta: WhatsApp > API Setup.');
                $this->line('Template OTP harus dibuat & disetujui di WhatsApp > Message Templates (kategori AUTHENTICATION).');
            }

            $this->line('Lalu jalankan: php artisan optimize:clear');

            return self::FAILURE;
        }

        try {
            if ($this->option('code') !== null && $this->option('code') !== '') {
                $ok = $whatsapp->verifyOtp($phone, (string) $this->option('code'));

                if ($ok === null) {
                    $this->warn('Driver ini tidak memakai Twilio Verify; cek kode tidak berlaku.');

                    return self::FAILURE;
                }

                $this->line('Verification Check: '.($ok ? 'VALID (approved)' : 'TIDAK VALID / kedaluwarsa'));

                return $ok ? self::SUCCESS : self::FAILURE;
            }

            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $result = $whatsapp->sendOtp($phone, $otp, 'Operator Uji');

            $this->info('Permintaan diterima provider (belum tentu sudah masuk ke WhatsApp).');
            $reference = $result['reference'] ?? '-';

            $this->line('Reference : '.(is_array($reference) ? json_encode($reference)
        : (string) $reference
            ));
            $this->line('Status    : '.($result['status'] ?? '-'));

            if (($result['driver'] ?? '') === 'twilio_verify') {
                $this->newLine();
                $this->line('Cek WhatsApp '.PhoneNumber::mask($phone).' untuk kode dari Twilio.');
                $this->line('Uji verifikasi: php artisan whatsapp:test '.$phone.' --code=KODE');
            }

            if (($result['driver'] ?? '') === 'meta') {
                $this->newLine();
                $this->line('Nomor uji Meta hanya bisa menerimanya bila nomor tersebut terdaftar sebagai');
                $this->line('"recipient testing phone number" di dashboard Meta (WhatsApp > API Setup > Phone numbers).');
                $this->line('Pesan dari nomor uji Meta tidak dipungut biaya, tapi Messaging limited tier tetap');
                $this->line('punya kuota percakapan 250/hari - pantau dari dashboard.');
            }
        } catch (WhatsAppException $e) {
            $this->error('GAGAL ('.$e->errorCode.'): '.$e->getMessage());

            return self::FAILURE;
        } catch (\Throwable $e) {
            $this->error('GAGAL: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
