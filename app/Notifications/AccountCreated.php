<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Password;

class AccountCreated extends Notification
{
    public function __construct(
        public string $password,
        public bool $resent = false,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->resent ? 'Your SalesPangea login details were resent' : 'Your SalesPangea login')
            ->markdown('mail.account-created', [
                'name' => $notifiable->name,
                'email' => $notifiable->email,
                'password' => $this->password,
                'loginUrl' => route('login'),
                'resetUrl' => $this->resetUrl($notifiable),
                'resent' => $this->resent,
            ]);
    }

    public function resetUrl(object $notifiable): string
    {
        $token = Password::broker()->createToken($notifiable);

        return url(route('password.reset', [
            'token' => $token,
            'email' => $notifiable->email,
        ], false));
    }
}
