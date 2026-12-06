<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetMail extends Mailable
{
    public function __construct(public readonly User $user, public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('auth_ui.mail.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-reset', with: [
            'name' => $this->user->first_name,
            'url' => $this->url,
            'minutes' => (int) config('auth.passwords.users.expire', 60),
        ]);
    }
}
