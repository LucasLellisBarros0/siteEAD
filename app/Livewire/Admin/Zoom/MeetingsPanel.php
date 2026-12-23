<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Zoom;

use App\Domain\Zoom\Exceptions\ZoomApiException;
use App\Domain\Zoom\Jobs\BackfillZoomMeetingsJob;
use App\Domain\Zoom\Repositories\MeetingRepositoryInterface;
use App\Domain\Zoom\Services\ZoomClient;
use App\Livewire\Concerns\UsesAdminPaginationView;
use App\Models\Meeting;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/** Replaces the legacy "zoom adm" reunioes.html + db.py-backed /api/reunioes* endpoints. */
#[Layout('components.layouts.admin')]
class MeetingsPanel extends Component
{
    use WithPagination;
    use UsesAdminPaginationView;

    public string $hostEmail = '';
    public string $altHostEmail = '';
    public string $curso = '';
    public string $professor = '';
    public string $topico = '';

    public ?int $editingId = null;
    public string $editTopico = '';
    public string $editCurso = '';
    public string $editProfessor = '';
    public string $editHosts = '';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $meeting = Meeting::with('alternativeHosts')->findOrFail($id);
        $this->editingId = $id;
        $this->editTopico = $meeting->topic;
        $this->editCurso = (string) $meeting->curso;
        $this->editProfessor = (string) $meeting->professor;
        $this->editHosts = $meeting->alternativeHosts->pluck('email')->implode("\n");
    }

    public function cancel(): void
    {
        $this->editingId = null;
    }

    public function save(ZoomClient $zoomClient, MeetingRepositoryInterface $meetings): void
    {
        $this->validate(['editTopico' => 'required|string|max:255']);

        $meeting = Meeting::findOrFail($this->editingId);
        $hosts = array_values(array_filter(array_map('trim', explode("\n", $this->editHosts))));

        try {
            $zoomClient->updateMeetingDetails($meeting->zoom_meeting_id, $this->editTopico, \App\Domain\Zoom\Support\ZoomAgenda::build($this->editCurso, $this->editProfessor));
            $zoomClient->updateAlternativeHosts($meeting->zoom_meeting_id, $hosts);
        } catch (ZoomApiException $e) {
            $this->addError('editTopico', "Falha ao atualizar no Zoom: {$e->getMessage()}");

            return;
        }

        $meeting->update(['topic' => $this->editTopico, 'curso' => $this->editCurso ?: null, 'professor' => $this->editProfessor ?: null]);
        $meetings->replaceAlternativeHosts($meeting, $hosts);

        session()->now('flash', ['message' => 'Reunião atualizada com sucesso.', 'type' => 'success']);
        $this->editingId = null;
    }

    public function delete(int $id, ZoomClient $zoomClient): void
    {
        $meeting = Meeting::findOrFail($id);

        try {
            $zoomClient->deleteMeeting($meeting->zoom_meeting_id);
        } catch (ZoomApiException $e) {
            $this->addError('editingId', "Falha ao excluir no Zoom: {$e->getMessage()}");

            return;
        }

        $meeting->delete();
        session()->now('flash', ['message' => 'Reunião excluída.', 'type' => 'success']);
    }

    public function startBackfill(ZoomClient $zoomClient): void
    {
        if (!$zoomClient->isConfigured()) {
            session()->now('flash', ['message' => 'Credenciais do Zoom ausentes. Configure ZOOM_ACCOUNT_ID, ZOOM_CLIENT_ID e ZOOM_CLIENT_SECRET no .env e reinicie os containers.', 'type' => 'error']);

            return;
        }

        if (BackfillZoomMeetingsJob::status()['running'] ?? false) {
            session()->now('flash', ['message' => 'Já existe uma atualização em andamento.', 'type' => 'error']);

            return;
        }

        $hostsFile = storage_path('app/zoom/hosts_backfill.txt');
        $hosts = is_file($hostsFile)
            ? collect(file($hostsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))->map(fn ($l) => trim($l))->filter(fn ($l) => $l !== '' && !str_starts_with($l, '#'))->values()->all()
            : [];

        if ($hosts === []) {
            session()->now('flash', ['message' => 'Nenhum host cadastrado em storage/app/zoom/hosts_backfill.txt.', 'type' => 'error']);

            return;
        }

        dispatch(new BackfillZoomMeetingsJob($hosts));
        session()->now('flash', ['message' => 'Atualização do painel iniciada em segundo plano.', 'type' => 'success']);
    }

    public function render(MeetingRepositoryInterface $meetings)
    {
        return view('livewire.admin.zoom.meetings-panel', [
            'meetings' => $meetings->search([
                'host_email' => $this->hostEmail,
                'alt_host_email' => $this->altHostEmail,
                'curso' => $this->curso,
                'professor' => $this->professor,
                'topico' => $this->topico,
            ], $this->getPage() ?: 1, 20),
            'backfillStatus' => BackfillZoomMeetingsJob::status(),
        ]);
    }
}
