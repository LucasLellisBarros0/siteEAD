<div>
    <h1 class="admin-page-title">Zoom — Reuniões Agendadas</h1>
    @include('admin.partials.flash')

    <div class="admin-card">
        <button wire:click="startBackfill" class="admin-btn">Atualizar Painel (buscar reuniões no Zoom)</button>
        @if ($backfillStatus)
            <p>
                @if ($backfillStatus['running'] ?? false)
                    Em andamento: {{ $backfillStatus['hosts_processados'] ?? 0 }} / {{ $backfillStatus['total_hosts'] ?? 0 }} hosts,
                    {{ $backfillStatus['novas'] ?? 0 }} nova(s) encontrada(s).
                @elseif ($backfillStatus['erro_fatal'] ?? null)
                    Erro: {{ $backfillStatus['erro_fatal'] }}
                @elseif ($backfillStatus['finished'] ?? false)
                    Última atualização: {{ $backfillStatus['novas'] ?? 0 }} nova(s) de {{ $backfillStatus['encontradas'] ?? 0 }} encontrada(s).
                @endif
            </p>
        @endif
    </div>

    <div class="admin-card admin-form">
        <div class="admin-field"><label>E-mail do anfitrião</label><input type="text" wire:model.live.debounce.400ms="hostEmail"></div>
        <div class="admin-field"><label>Anfitrião alternativo</label><input type="text" wire:model.live.debounce.400ms="altHostEmail"></div>
        <div class="admin-field"><label>Curso</label><input type="text" wire:model.live.debounce.400ms="curso"></div>
        <div class="admin-field"><label>Professor</label><input type="text" wire:model.live.debounce.400ms="professor"></div>
        <div class="admin-field"><label>Tópico</label><input type="text" wire:model.live.debounce.400ms="topico"></div>
    </div>

    @if ($editingId)
        <form wire:submit="save" class="admin-card admin-form">
            <h2>Editar reunião #{{ $editingId }}</h2>
            <div class="admin-field"><label>Tópico</label><input type="text" wire:model="editTopico">
                @error('editTopico') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field"><label>Curso</label><input type="text" wire:model="editCurso"></div>
            <div class="admin-field"><label>Professor</label><input type="text" wire:model="editProfessor"></div>
            <div class="admin-field"><label>Anfitriões alternativos (um e-mail por linha)</label><textarea wire:model="editHosts" rows="3"></textarea></div>
            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Salvar no Zoom</button>
                <button type="button" wire:click="cancel" class="admin-btn">Cancelar</button>
            </div>
        </form>
    @endif

    <table class="admin-table">
        <thead><tr><th>Anfitrião</th><th>Tópico</th><th>Curso</th><th>Professor</th><th>Agendada em</th><th></th></tr></thead>
        <tbody>
            @forelse ($meetings as $meeting)
                <tr>
                    <td>{{ $meeting->host_email }}</td>
                    <td>{{ $meeting->topic }}</td>
                    <td>{{ $meeting->curso }}</td>
                    <td>{{ $meeting->professor }}</td>
                    <td>{{ $meeting->scheduled_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <a href="{{ $meeting->join_url }}" target="_blank" class="admin-btn admin-btn--sm">Link</a>
                        <button wire:click="edit({{ $meeting->id }})" class="admin-btn admin-btn--sm">Editar</button>
                        <button wire:click="delete({{ $meeting->id }})" wire:confirm="Excluir esta reunião no Zoom?" class="admin-btn admin-btn--sm admin-btn--danger">Excluir</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Nenhuma reunião encontrada.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $meetings->links() }}
</div>
