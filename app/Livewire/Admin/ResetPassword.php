<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.guest')]
class ResetPassword extends Component
{
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function save(): void
    {
        $this->validate([
            'email' => 'required|email',
            'password' => ['required', 'min:8', 'confirmed'],
        ], [
            'password.confirmed' => 'A confirmação de senha não confere.',
        ], ['email' => 'e-mail', 'password' => 'nova senha']);

        // Brute-forcing the token is impractical, but cap attempts anyway.
        $key = 'reset:ip:' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('email', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }
        RateLimiter::hit($key, 900);

        $status = Password::reset(
            [
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token' => $this->token,
                'active' => true,
            ],
            function ($user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            AuditableAction::dispatch('password_reset_failure', 'warning', $this->email, 'Link inválido ou expirado');
            $this->addError('email', 'Link inválido ou expirado. Peça uma nova redefinição.');

            return;
        }

        AuditableAction::dispatch('password_reset_success', 'warning', $this->email, 'Senha redefinida por e-mail');
        session()->flash('flash', ['message' => 'Senha redefinida. Entre com a nova senha.', 'type' => 'success']);

        $this->redirectRoute('admin.login');
    }

    public function render()
    {
        return view('livewire.admin.reset-password');
    }
}
