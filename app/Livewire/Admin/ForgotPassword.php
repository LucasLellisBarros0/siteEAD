<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.guest')]
class ForgotPassword extends Component
{
    public string $email = '';
    public bool $sent = false;

    public function send(): void
    {
        $this->validate(['email' => 'required|email|max:255'], [], ['email' => 'e-mail']);

        $keys = ['forgot:email:' . strtolower($this->email), 'forgot:ip:' . request()->ip()];
        if (collect($keys)->contains(fn ($key) => RateLimiter::tooManyAttempts($key, 5))) {
            $this->addError('email', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }
        foreach ($keys as $key) {
            RateLimiter::hit($key, 900);
        }

        // Only active users get a link. The outcome is never shown, so the form
        // can't be used to find out which e-mails are registered.
        $status = Password::sendResetLink(['email' => $this->email, 'active' => true]);

        AuditableAction::dispatch(
            'password_reset_requested',
            'info',
            $this->email,
            $status === Password::RESET_LINK_SENT ? 'Link de redefinição enviado' : 'Pedido ignorado (' . $status . ')',
        );

        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.admin.forgot-password');
    }
}
