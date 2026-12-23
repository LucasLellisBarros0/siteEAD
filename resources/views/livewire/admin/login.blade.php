<div class="admin-login">
    <form wire:submit="login" class="admin-login__form">
        <h1>CMS UNIVAG EAD</h1>

        @include('admin.partials.flash')

        <div class="admin-field">
            <label>Usuário ou e-mail</label>
            <input type="text" wire:model="identifier" autofocus autocomplete="username" placeholder="email@dominio.com ou admin">
            @error('identifier') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>

        <div class="admin-field">
            <label>Senha</label>
            <div class="admin-login__pw-wrap" x-data="{ show: false }">
                <input :type="show ? 'text' : 'password'" type="password" wire:model="password" autocomplete="current-password" placeholder="••••••••">
                <button type="button" class="admin-login__pw-eye" @click="show = !show" :title="show ? 'Ocultar senha' : 'Mostrar senha'" title="Mostrar senha">
                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            @error('password') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>

        <p><a href="{{ route('admin.password.request') }}">Esqueci minha senha</a></p>

        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--primary" wire:loading.attr="disabled">Entrar</button>
            <a href="{{ route('home') }}" class="admin-btn admin-btn--secondary">Voltar ao site</a>
        </div>
    </form>
</div>
