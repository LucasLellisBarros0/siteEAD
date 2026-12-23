<div>
    <h1 class="admin-page-title">Logs</h1>

    <div class="admin-card admin-form">
        <div class="admin-form-grid">
            <div class="admin-field">
                <label>Buscar (evento, usuário ou descrição)</label>
                <input type="text" wire:model.live.debounce.400ms="search">
            </div>
            <div class="admin-field">
                <label>Severidade</label>
                <select wire:model.live="severity">
                    <option value="">Todas</option>
                    <option value="info">Info</option>
                    <option value="warning">Warning</option>
                    <option value="error">Error</option>
                    <option value="critical">Critical</option>
                </select>
            </div>
        </div>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Quando</th><th>Evento</th><th>Severidade</th><th>Usuário</th><th>IP</th><th>Descrição</th></tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->event_type }}</td>
                        <td>
                            <span class="admin-badge {{ in_array($log->severity, ['error', 'critical']) ? 'admin-badge--inactive' : 'admin-badge--active' }}">
                                {{ $log->severity }}
                            </span>
                        </td>
                        <td>{{ $log->user ?? '—' }}</td>
                        <td><small>{{ $log->ip }}</small></td>
                        <td>{{ $log->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Nenhum evento encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
</div>
