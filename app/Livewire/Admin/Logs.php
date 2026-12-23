<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\UsesAdminPaginationView;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Full, paginated/filterable version of the "últimos 50 eventos" shown in Configurações. */
#[Layout('components.layouts.admin', ['title' => 'Logs'])]
class Logs extends Component
{
    use WithPagination;
    use UsesAdminPaginationView;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $severity = '';

    public function mount(): void
    {
        Gate::authorize('manage-system');
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $logs = AuditLog::query()
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q2) => $q2
                ->where('event_type', 'like', "%{$this->search}%")
                ->orWhere('user', 'like', "%{$this->search}%")
                ->orWhere('description', 'like', "%{$this->search}%")))
            ->when($this->severity !== '', fn ($q) => $q->where('severity', $this->severity))
            ->latest('created_at')
            ->paginate(50);

        return view('livewire.admin.logs', ['logs' => $logs]);
    }
}
