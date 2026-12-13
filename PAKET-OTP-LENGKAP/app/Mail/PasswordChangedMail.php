<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $account) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pemberitahuan Perubahan Password Akun – Diskominsa Aceh');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-changed', with: ['account' => $this->account]);
    }

    public function attachments(): array
    {
        return [];
    }
}
