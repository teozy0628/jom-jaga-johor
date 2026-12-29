<?php

namespace App\Services\Mail;

use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class OtpMailDispatcher
{
    /**
     * Dispatch the 6-digit password reset code using HTTPS mail APIs when configured
     * (bypassing PaaS SMTP port blocks on 25/465/587), otherwise fall back to Laravel Mail.
     *
     * @return 'http'|'laravel_mail'
     */
    public function sendPasswordResetCode(User $user, string $code, int $expiresMinutes = 60): string
    {
        $subject = '[Jom Jaga Johor] Password Reset Verification Code';
        $fromAddress = (string) config('mail.from.address', 'noreply@jomjagajohor.my');
        $fromName = (string) config('mail.from.name', 'Jom Jaga Johor');

        $brevoKey = (string) config('services.brevo.api_key', '');
        $resendKey = (string) config('services.resend.key', '');
        $webhookUrl = (string) config('services.mail_webhook.url', '');

        if ($brevoKey === '' && $resendKey === '' && $webhookUrl === '') {
            Mail::to($user->email)->send(new PasswordResetCodeMail($user, $code, $expiresMinutes));

            return 'laravel_mail';
        }

        $html = view('emails.password-reset-code', [
            'user' => $user,
            'code' => $code,
            'expiresMinutes' => $expiresMinutes,
        ])->render();

        if ($brevoKey !== '') {
            $res = Http::timeout(12)
                ->acceptJson()
                ->withHeaders(['api-key' => $brevoKey])
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => ['name' => $fromName, 'email' => $fromAddress],
                    'to' => [['email' => $user->email, 'name' => $user->name]],
                    'subject' => $subject,
                    'htmlContent' => $html,
                ]);

            if (! $res->successful()) {
                throw new RuntimeException("Brevo HTTP {$res->status()}: " . $res->body());
            }

            return 'http';
        }

        if ($resendKey !== '') {
            $resendFrom = config('services.resend.from', "{$fromName} <onboarding@resend.dev>");
            $res = Http::timeout(12)
                ->acceptJson()
                ->withToken($resendKey)
                ->post('https://api.resend.com/emails', [
                    'from' => $resendFrom,
                    'to' => [$user->email],
                    'subject' => $subject,
                    'html' => $html,
                ]);

            if (! $res->successful()) {
                throw new RuntimeException("Resend HTTP {$res->status()}: " . $res->body());
            }

            return 'http';
        }

        $res = Http::timeout(15)
            ->acceptJson()
            ->post($webhookUrl, [
                'secret' => (string) config('services.mail_webhook.secret', ''),
                'to' => $user->email,
                'to_name' => $user->name,
                'subject' => $subject,
                'html' => $html,
                'code' => $code,
                'expires_minutes' => $expiresMinutes,
            ]);

        if (! $res->successful()) {
            throw new RuntimeException("Mail webhook HTTP {$res->status()}: " . $res->body());
        }

        return 'http';
    }
}
