<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Shared\Events\AuditableAction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends the session of a user deactivated after logging in (legacy only checked at login). */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->active) {
            AuditableAction::dispatch('session_revoked', 'warning', $user->username, 'Sessão encerrada: usuário inativo');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
