<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Services\BackupService;
use App\Domain\Shared\Events\AuditableAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Port of legacy admin/backup.php — see BackupService for the format. */
#[Layout('components.layouts.admin')]
class Backup extends Component
{
    use WithFileUploads;

    public $backupFile = null;
    public bool $includeUsers = false;
    public bool $confirmed = false;
    public ?array $lastRestore = null;

    public function mount(): void
    {
        Gate::authorize('manage-backups');
    }

    public function render()
    {
        return view('livewire.admin.backup', ['tables' => BackupService::TABLES]);
    }

    public function download(BackupService $backups): BinaryFileResponse
    {
        Gate::authorize('manage-backups');
        @set_time_limit(300);

        $path = $backups->export();
        AuditableAction::dispatch('backup_downloaded', description: 'Backup completo exportado');

        return response()
            ->download($path, 'univag_backup_' . now()->format('Y-m-d_H-i-s') . '.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    public function restore(BackupService $backups): void
    {
        Gate::authorize('manage-backups');

        $this->validate([
            'backupFile' => 'required|file|mimes:zip|max:65536',
            'confirmed' => 'accepted',
        ], [
            'confirmed.accepted' => 'Confirme que entende que o conteúdo atual será substituído.',
        ], ['backupFile' => 'arquivo de backup']);

        @set_time_limit(300);

        try {
            $result = $backups->import($this->backupFile->getRealPath(), $this->includeUsers);
        } catch (\Throwable $e) {
            report($e);
            session()->now('flash', ['message' => 'Erro no restore: ' . $e->getMessage(), 'type' => 'error']);

            return;
        }

        $this->lastRestore = $result;
        AuditableAction::dispatch('backup_restored', 'warning', description: 'Restore de backup: ' . collect($result['tables'])
            ->map(fn ($count, $table) => "{$table}({$count})")->implode(', '));

        $this->reset(['backupFile', 'confirmed']);
        session()->now('flash', [
            'message' => "Restore concluído (backup de {$result['manifest']['created_at']}): " . array_sum($result['tables']) . " registros e {$result['files']} arquivos restaurados.",
            'type' => 'success',
        ]);
    }
}
