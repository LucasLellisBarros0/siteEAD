<div class="admin-login">
    <form wire:submit="send" class="admin-login__form">
        <h1>Esqueci minha senha</h1>

        @if ($sent)
            <p>Se o e-mail estiver cadastrado e ativo, enviaremos um link para redefinir a senha. O link expira em {{ (int) config('auth.passwords.users.expire') }} minutos.</p>
            <div class="admin-actions-row">
                <a href="{{ route('admin.login') }}" class="admin-btn admin-btn--primary">Voltar ao login</a>
            </div>
        @else
            <p>Informe o e-mail da sua conta para receber o link de redefinição.</p>

            <div class="admin-field">
                <label>E-mail</label>
                <input type="email" wire:model="email" autofocus autocomplete="email" placeholder="email@dominio.com">
                @error('email') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="admin-actions-row">
                <button type="submit" class="admin-btn admin-btn--primary" wire:loading.attr="disabled">Enviar link</button>
                <a href="{{ route('admin.login') }}" class="admin-btn admin-btn--secondary">Voltar ao login</a>
            </div>
        @endif
    </form>
</div>
