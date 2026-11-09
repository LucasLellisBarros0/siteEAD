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
        <div class="admin-form-actions">
            <button type="submit" class="admin-btn admin-btn--primary">Alterar senha</button>
        </div>
    </form>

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
</div>
