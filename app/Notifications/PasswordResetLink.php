<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Password;

class PasswordResetLink extends Notification
{
    public string $resetUrl = '';

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->resetUrl = $this->makeResetUrl($notifiable);

        return (new MailMessage)
            ->subject('Reset your SalesPangea password')
            ->markdown('mail.password-reset-link', [
                'name' => $notifiable->name,
                'email' => $notifiable->email,
                'resetUrl' => $this->resetUrl,
                'expiresIn' => (int) config('auth.passwords.users.expire'),
            ]);
    }

    public function makeResetUrl(object $notifiable): string
    {
        $token = Password::broker()->createToken($notifiable);

        return url(route('password.reset', [
            'token' => $token,
            'email' => $notifiable->email,
        ], false));
    }
}
