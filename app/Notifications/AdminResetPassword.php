<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Password-reset e-mail. Queued so the HTTP response time doesn't reveal
 * whether the address exists (the SMTP round-trip happens in the worker).
 */
class AdminResetPassword extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.users.expire');
        $url = URL::route('admin.password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Redefinição de senha — CMS UNIVAG EAD')
            ->greeting('Olá, ' . ($notifiable->name ?: $notifiable->username) . '!')
            ->line('Recebemos um pedido para redefinir a senha da sua conta no CMS UNIVAG EAD.')
            ->action('Redefinir senha', $url)
            ->line("Este link expira em {$minutes} minutos e só pode ser usado uma vez.")
            ->line('Se você não fez esse pedido, ignore este e-mail: sua senha continua a mesma.');
    }
}
