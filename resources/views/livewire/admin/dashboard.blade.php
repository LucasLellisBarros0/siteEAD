<div>
    <h1 class="admin-page-title">Dashboard</h1>

    <div class="admin-grid-cards">
        @foreach ($cards as $card)
            @continue(isset($card['can']) && !auth()->user()->can($card['can']))
            <a href="{{ route($card['route']) }}" class="admin-stat-card" style="text-decoration:none;color:inherit">
                <div class="admin-stat-card__icon" style="background:{{ $card['color'] }}1f;color:{{ $card['color'] }}"><i class="bi {{ $card['icon'] }}" style="font-size:1.4rem"></i></div>
                <div class="admin-stat-card__body">
                    <h2>{{ $card['label'] }}</h2>
                    <strong>{{ $card['value'] }}</strong>
                </div>
            </a>
        @endforeach
    </div>

    <div class="admin-card">
        <h2>Atividade recente</h2>
        <table class="admin-table">
            <thead>
                <tr><th>Quando</th><th>Evento</th><th>Usuário</th><th>Descrição</th></tr>
            </thead>
            <tbody>
                @forelse ($recentActivity as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $log->event_type }}</td>
                        <td>{{ $log->user ?? '—' }}</td>
                        <td>{{ $log->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Nenhum evento registrado ainda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
