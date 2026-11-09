<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Replaces the legacy admin/login.php + includes/functions.php::admin_attempt_login().
 * Rate limiting now goes through Laravel's RateLimiter (cache-backed, Redis in
 * this app) instead of the bespoke `login_attempts` table — see plano de
 * migração, "Autenticação".
 */
#[Layout('components.layouts.guest')]
class Login extends Component
{
    public string $identifier = '';
    public string $password = '';

    public function login(): void
    {
        $this->validate([
            'identifier' => 'required|string',
            'password' => 'required|string',
        ]);

        // Legacy rule: 5 failures in 15 min block by user OR by IP (independently),
        // so one IP can't spray many users and many IPs can't hammer one user.
        $throttleKeys = ['login:user:' . strtolower($this->identifier), 'login:ip:' . request()->ip()];

        if (collect($throttleKeys)->contains(fn ($key) => RateLimiter::tooManyAttempts($key, 5))) {
            AuditableAction::dispatch('login_blocked', 'warning', $this->identifier, 'Rate limit atingido');
            $this->addError('identifier', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }

        $credentials = [
            filter_var($this->identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username' => $this->identifier,
            'password' => $this->password,
            'active' => true, // inactive users can't log in (legacy: WHERE active = 1)
        ];

        // No "remember me": session expires with SESSION_LIFETIME, like the legacy 2h session.
        if (!Auth::attempt($credentials)) {
            foreach ($throttleKeys as $key) {
                RateLimiter::hit($key, 900);
            }
            AuditableAction::dispatch('login_failure', 'warning', $this->identifier, 'Credenciais inválidas');
            $this->addError('identifier', 'Usuário/senha inválidos.');

            return;
        }

        RateLimiter::clear($throttleKeys[0]);
        session()->regenerate();

        AuditableAction::dispatch('login_success', 'info', $this->identifier, 'Login realizado');

        $this->redirect(route('admin.dashboard'), navigate: false);
    }

    public function render()
    {
        return view('livewire.admin.login');
    }
}
