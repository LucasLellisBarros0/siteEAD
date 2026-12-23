<div>
    <h1 class="admin-page-title">Configurações</h1>
    @include('admin.partials.flash')

    <form wire:submit="changePassword" class="admin-card admin-form">
        <h2>Alterar minha senha</h2>
        <div class="admin-field">
            <label>Senha atual</label>
            <input type="password" wire:model="current_password" autocomplete="current-password">
            @error('current_password') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label>Nova senha (mínimo 8 caracteres)</label>
            <input type="password" wire:model="new_password" autocomplete="new-password">
            @error('new_password') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label>Confirmar nova senha</label>
            <input type="password" wire:model="new_password_confirmation" autocomplete="new-password">
        </div>
        <x-admin.fab-save label="Alterar senha" />
    </form>

    @can('manage-system')
        <section class="admin-card">
            <h2>Manutenção</h2>
            <p style="opacity:.7;margin-top:0">
                Limpa o cache de configuração, rotas, views, dados (conteúdo da home, imagens nomeadas, etc.) e o
                bytecode compilado do PHP (OPcache) — use depois de qualquer alteração de código que não parece ter
                "pegado", tanto aqui em localhost quanto em produção. Como o OPcache não fica mais revalidando
                arquivos sozinho a cada requisição (isso tinha um custo real), este botão é agora a forma de avisar
                o PHP que algo mudou.
            </p>
            <button type="button" wire:click="clearCaches" wire:confirm="Limpar todos os caches do sistema?" class="admin-btn admin-btn--warning" wire:loading.attr="disabled">
                <i class="bi bi-arrow-clockwise"></i> Limpar caches
            </button>
        </section>
    @endcan

    <section class="admin-card">
        <h2>Informações do servidor</h2>
        @foreach (['Aplicação', 'Limites'] as $group)
            <h3>{{ $group }}</h3>
            <table class="admin-table">
                <tbody>
                    @foreach ($info[$group] as $label => $value)
                        <tr><th style="width:40%;text-align:left">{{ $label }}</th><td>{{ $value }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <h3>Extensões PHP</h3>
        <p>
            @foreach ($info['extensions'] as $ext => $loaded)
                <span style="display:inline-block;padding:2px 10px;margin:2px;border-radius:999px;font-size:.8rem;font-weight:700;
                             background:{{ $loaded ? '#d1fae5' : '#fee2e2' }};color:{{ $loaded ? '#065f46' : '#991b1b' }}">
                    {{ $loaded ? '✓' : '✗' }} {{ $ext }}
                </span>
            @endforeach
        </p>
    </section>

    @can('manage-system')
        <section class="admin-card">
            <div class="admin-panel__header">
                <h2>Logs (últimos 50 eventos)</h2>
                <a href="{{ route('admin.logs.index') }}" class="admin-btn admin-btn--secondary">Ver todos</a>
            </div>
            <table class="admin-table">
                <thead>
                    <tr><th>Quando</th><th>Evento</th><th>Usuário</th><th>Descrição</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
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
        </section>
    @endcan
</div>
