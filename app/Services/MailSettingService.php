<?php

namespace App\Services;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class MailSettingService
{
    /**
     * @var array<string, mixed>|null
     */
    private static ?array $fallback = null;

    public function apply(): void
    {
        $this->rememberFallback();

        if (! Schema::hasTable('mail_settings')) {
            return;
        }

        $setting = MailSetting::current();
        if (! $setting?->is_enabled || blank($setting->host)) {
            config(self::$fallback ?? []);
            Mail::purge('smtp');

            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $setting->host,
            'mail.mailers.smtp.port' => (int) $setting->port,
            'mail.mailers.smtp.username' => $setting->username,
            'mail.mailers.smtp.password' => $setting->password,
            'mail.mailers.smtp.scheme' => $this->scheme($setting->encryption),
            'mail.from.address' => $setting->from_address ?: (self::$fallback['mail.from.address'] ?? config('mail.from.address')),
            'mail.from.name' => $setting->from_name ?: (self::$fallback['mail.from.name'] ?? config('mail.from.name')),
        ]);

        Mail::purge('smtp');
    }

    /**
     * Laravel's SMTP mailer only accepts smtp (STARTTLS, port 587) or smtps (implicit TLS, port 465).
     */
    private function scheme(?string $encryption): string
    {
        return match ($encryption) {
            'smtps', 'ssl' => 'smtps',
            default => 'smtp',
        };
    }

    private function rememberFallback(): void
    {
        if (self::$fallback !== null) {
            return;
        }

        self::$fallback = [
            'mail.default' => config('mail.default'),
            'mail.mailers.smtp.host' => config('mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => config('mail.mailers.smtp.port'),
            'mail.mailers.smtp.username' => config('mail.mailers.smtp.username'),
            'mail.mailers.smtp.password' => config('mail.mailers.smtp.password'),
            'mail.mailers.smtp.scheme' => config('mail.mailers.smtp.scheme'),
            'mail.from.address' => config('mail.from.address'),
            'mail.from.name' => config('mail.from.name'),
        ];
    }
}
