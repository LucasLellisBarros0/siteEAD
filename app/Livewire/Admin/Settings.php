<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use Illuminate\Support\Facades\DB;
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
        return view('livewire.admin.settings', ['info' => $this->serverInfo()]);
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
