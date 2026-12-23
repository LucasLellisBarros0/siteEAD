<div class="admin-login">
    <form wire:submit="save" class="admin-login__form">
        <h1>Redefinir senha</h1>

        <div class="admin-field">
            <label>E-mail</label>
            <input type="email" wire:model="email" autocomplete="email">
            @error('email') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>

        <div class="admin-field">
            <label>Nova senha (mínimo 8 caracteres)</label>
            <input type="password" wire:model="password" autocomplete="new-password" autofocus>
            @error('password') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>

        <div class="admin-field">
            <label>Confirmar nova senha</label>
            <input type="password" wire:model="password_confirmation" autocomplete="new-password">
        </div>

        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--primary" wire:loading.attr="disabled">Redefinir senha</button>
            <a href="{{ route('admin.login') }}" class="admin-btn admin-btn--secondary">Cancelar</a>
        </div>
    </form>
</div>
