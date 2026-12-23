<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Port of legacy admin/settings.php: change own password + read-only
 * server/runtime info. The legacy full phpinfo() dump is intentionally
 * dropped (it leaks env/paths to any logged-in editor).
 */
#[Layout('components.layouts.admin')]
class Settings extends Component
{
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    public function render()
    {
        return view('livewire.admin.settings', [
            'info' => $this->serverInfo(),
            'logs' => Gate::allows('manage-system') ? AuditLog::query()->latest('created_at')->limit(50)->get() : collect(),
        ]);
    }

    /**
     * Clears every framework cache (config/route/view/cache) — moved here from the
     * dashboard's "Atividade recente" page so admins have one button to force the
     * app to pick up a change, in both local dev and production. In production
     * config/routes are cached (see docker/entrypoint.sh), so clearing without
     * rebuilding would leave every request slower until the next deploy — this
     * re-runs `optimize` right after, there only, to restore that.
     *
     * Also resets OPcache's compiled-bytecode cache. opcache.validate_timestamps
     * is off (docker/php/opcache.ini) so PHP no longer re-checks file mtimes on
     * its own (that per-request check was itself a real cost) — this button is
     * now the only way a code change (ours or a deploy) gets picked up.
     * opcache_reset() clears the shared-memory cache for every PHP-FPM worker
     * at once, not just the one handling this request.
     */
    public function clearCaches(): void
    {
        Gate::authorize('manage-system');

        Artisan::call('optimize:clear');
        if (app()->environment('production')) {
            Artisan::call('optimize');
        }

        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        AuditableAction::dispatch('caches_cleared', description: 'Caches do sistema limpos a partir do painel');
        session()->now('flash', ['message' => 'Caches limpos com sucesso.', 'type' => 'success']);
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ], [], [
            'current_password' => 'senha atual',
            'new_password' => 'nova senha',
        ]);

        $user = auth()->user();
        $user->update(['password' => Hash::make($this->new_password)]);

        AuditableAction::dispatch('password_changed', user: $user->username, description: 'Usuário alterou a própria senha');

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        session()->now('flash', ['message' => 'Senha alterada com sucesso.', 'type' => 'success']);
    }

    /** @return array<string, mixed> */
    private function serverInfo(): array
    {
        try {
            $dbVersion = match (DB::getDriverName()) {
                'sqlite' => 'SQLite ' . DB::selectOne('select sqlite_version() as v')->v,
                default => (string) DB::selectOne('select version() as v')->v,
            };
        } catch (\Throwable) {
            $dbVersion = 'n/d';
        }

        return [
            'Aplicação' => [
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'Banco de dados' => $dbVersion,
                'Ambiente' => app()->environment(),
                'Fila' => config('queue.default'),
                'Cache' => config('cache.default'),
                'Fuso horário' => config('app.timezone'),
            ],
            'Limites' => [
                'Memória' => ini_get('memory_limit'),
                'Upload máximo' => ini_get('upload_max_filesize'),
                'POST máximo' => ini_get('post_max_size'),
                'Tempo máx. execução' => ini_get('max_execution_time') . 's',
            ],
            'extensions' => collect(['pdo_mysql', 'redis', 'gd', 'mbstring', 'curl', 'zip', 'intl', 'opcache', 'fileinfo'])
                ->mapWithKeys(fn ($ext) => [$ext => extension_loaded($ext) || ($ext === 'opcache' && extension_loaded('Zend OPcache'))])
                ->all(),
        ];
    }
}
