<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserAccountCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $account) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pemberitahuan Pembuatan Akun '.$this->account['role_label'].' – Diskominsa Aceh');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.account-created', with: ['account' => $this->account]);
    }

    public function attachments(): array
    {
        return [];
    }
}
