<div>
    <h1 class="admin-page-title">Zoom — Reuniões Agendadas</h1>
    @include('admin.partials.flash')

    <div class="admin-card" @if ($backfillStatus['running'] ?? false) wire:poll.2s @endif>
        <button wire:click="startBackfill" wire:loading.attr="disabled" wire:target="startBackfill" class="admin-btn" @disabled($backfillStatus['running'] ?? false)>
            <span wire:loading.remove wire:target="startBackfill">Atualizar Painel (buscar reuniões no Zoom)</span>
            <span wire:loading wire:target="startBackfill">Iniciando…</span>
        </button>
        @if ($backfillStatus)
            @php
                $total = (int) ($backfillStatus['total_hosts'] ?? 0);
                $done = (int) ($backfillStatus['hosts_processados'] ?? 0);
                $pct = $total > 0 ? min(100, (int) round($done / $total * 100)) : 0;
                $avisos = $backfillStatus['avisos'] ?? [];
            @endphp
            @if ($backfillStatus['running'] ?? false)
                <p>Em andamento: {{ $done }} / {{ $total }} hosts ({{ $pct }}%), {{ $backfillStatus['encontradas'] ?? 0 }} encontrada(s), {{ $backfillStatus['novas'] ?? 0 }} nova(s).</p>
                <div style="background:#e5e7eb;border-radius:6px;height:12px;overflow:hidden" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                    <div style="background:#2563eb;height:100%;width:{{ $pct }}%;transition:width .4s"></div>
                </div>
            @elseif ($backfillStatus['erro_fatal'] ?? null)
                <p style="color:#b91c1c">Erro: {{ $backfillStatus['erro_fatal'] }}</p>
            @elseif ($backfillStatus['finished'] ?? false)
                <p>Última atualização: {{ $backfillStatus['novas'] ?? 0 }} nova(s) de {{ $backfillStatus['encontradas'] ?? 0 }} encontrada(s), em {{ $done }} / {{ $total }} hosts.</p>
                @if (count($avisos) > 0)
                    <details style="color:#b45309">
                        <summary>{{ count($avisos) }} aviso(s) — {{ $avisos[0] }}</summary>
                        <ul>
                            @foreach ($avisos as $aviso)
                                <li>{{ $aviso }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @endif
        @endif
    </div>

    <div class="admin-card admin-form admin-filter-grid">
        <div class="admin-field admin-filter-grid__span-3"><label for="filter-hostEmail">E-mail do anfitrião</label><input type="text" id="filter-hostEmail" wire:model.live.debounce.400ms="hostEmail"></div>
        <div class="admin-field admin-filter-grid__span-3"><label for="filter-altHostEmail">Anfitrião alternativo</label><input type="text" id="filter-altHostEmail" wire:model.live.debounce.400ms="altHostEmail"></div>
        <div class="admin-field admin-filter-grid__span-2"><label for="filter-curso">Curso</label><input type="text" id="filter-curso" wire:model.live.debounce.400ms="curso"></div>
        <div class="admin-field admin-filter-grid__span-2"><label for="filter-professor">Professor</label><input type="text" id="filter-professor" wire:model.live.debounce.400ms="professor"></div>
        <div class="admin-field admin-filter-grid__span-2"><label for="filter-topico">Tópico</label><input type="text" id="filter-topico" wire:model.live.debounce.400ms="topico"></div>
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
                <button type="button" wire:click="cancel" class="admin-btn">Cancelar</button>
            </div>
            <x-admin.fab-save label="Salvar no Zoom" />
        </form>
    @endif

    <div class="admin-card" style="padding:0">
        <div style="padding:14px 18px;border-bottom:1px solid #edf2f7;color:#64748b;font-size:.9rem">
            <strong style="color:#0f172a">{{ number_format($meetings->total(), 0, ',', '.') }}</strong>
            reunião(ões) encontrada(s)
            <span wire:loading wire:target="hostEmail,altHostEmail,curso,professor,topico,gotoPage,nextPage,previousPage"> · carregando…</span>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Agendada em</th>
                        <th>Tópico</th>
                        <th>Curso</th>
                        <th>Professor</th>
                        <th>Anfitrião</th>
                        <th class="admin-table-actions">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($meetings as $meeting)
                        <tr wire:key="meeting-{{ $meeting->id }}">
                            <td style="white-space:nowrap">
                                {{ $meeting->scheduled_at?->format('d/m/Y') }}
                                <div style="color:#64748b;font-size:.8rem">{{ $meeting->scheduled_at?->format('H:i') }}</div>
                            </td>
                            <td style="min-width:260px;max-width:420px">
                                <strong>{{ $meeting->topic }}</strong>
                                @if ($meeting->recurring)
                                    <span class="admin-badge admin-badge--active" title="Reunião recorrente">Recorrente</span>
                                @endif
                            </td>
                            <td>{{ $meeting->curso ?: '—' }}</td>
                            <td>{{ $meeting->professor ?: '—' }}</td>
                            <td style="font-size:.85rem;word-break:break-all">{{ $meeting->host_email }}</td>
                            <td>
                                <x-admin.row-actions
                                    edit-click="edit({{ $meeting->id }})"
                                    delete-click="delete({{ $meeting->id }})"
                                    delete-confirm="Excluir esta reunião no Zoom?"
                                >
                                    <x-slot:before>
                                        <a href="{{ $meeting->join_url }}" target="_blank" rel="noopener" class="admin-btn admin-btn--icon admin-btn--secondary" title="Abrir link da reunião"><i class="bi bi-link-45deg"></i></a>
                                    </x-slot:before>
                                </x-admin.row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;padding:32px;color:#64748b">Nenhuma reunião encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $meetings->links() }}
</div>
