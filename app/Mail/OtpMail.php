<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otp,
        public ?string $recipientName = null,
        public int $ttlMinutes = 5,
        public string $purpose = 'reset password',
    ) {}

    public function envelope(): Envelope
    {
        $label = config('otp.app_label', 'ABSENSI MAGANG');

        return new Envelope(
            from: new Address(
                (string) config('mail.from.address', 'no-reply@localhost'),
                (string) config('mail.from.name', $label),
            ),
            subject: 'Kode OTP '.$label.' - Verifikasi '.$this->purpose,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
            with: [
                'otp' => $this->otp,
                'recipientName' => $this->recipientName,
                'ttlMinutes' => $this->ttlMinutes,
                'purpose' => $this->purpose,
                'appLabel' => config('otp.app_label', 'ABSENSI MAGANG'),
                'appName' => config('app.name', 'Absensi Peserta Magang'),
            ],
        );
    }
}
