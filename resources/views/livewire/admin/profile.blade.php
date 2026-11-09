<div>
    <h1 class="admin-page-title">Meu perfil</h1>
    @include('admin.partials.flash')

    <section class="admin-card admin-form">
        <h2>Foto</h2>
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
            <div class="admin-topbar__avatar" style="width:84px;height:84px;font-size:2rem;background:#0d0f5e;border-color:#e5e7eb">
                @if ($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->username }}">
                @else
                    {{ $user->initial() }}
                @endif
            </div>
            <div>
                <input type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                <small style="display:block;opacity:.6">JPG, PNG, WebP ou GIF — máx. 2 MB. Aparece no topo do painel.</small>
                <div wire:loading wire:target="avatar" style="font-size:.85rem">Enviando…</div>
                @error('avatar') <span class="admin-field-error">{{ $message }}</span> @enderror
                @if ($user->avatar_path)
                    <button type="button" wire:click="removeAvatar" wire:confirm="Remover sua foto?" class="admin-btn admin-btn--sm admin-btn--danger" style="margin-top:8px">
                        <i class="bi bi-trash"></i> Remover foto</button>
                @endif
            </div>
        </div>
    </section>

    <form wire:submit="saveTheme" class="admin-card admin-form"
          x-data="{ c1: @entangle('ui_color'), c2: @entangle('ui_color_2'), deg: @entangle('ui_grad_deg') }">
        <h2>Tema do painel</h2>
        <p style="opacity:.7;margin-top:0">Cores do topo e do cabeçalho das tabelas, e a fonte do painel. Só para você.</p>

        <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-end">
            <div class="admin-field">
                <label>Cor 1</label>
                <input type="color" :value="c1 || '#0d0f5e'" @input="c1 = $event.target.value" style="width:64px;height:38px;padding:2px">
                @error('ui_color') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Cor 2</label>
                <input type="color" :value="c2 || '#1a1a2e'" @input="c2 = $event.target.value" style="width:64px;height:38px;padding:2px">
                @error('ui_color_2') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field" style="min-width:220px">
                <label>Ângulo do gradiente: <span x-text="deg"></span>°</label>
                <input type="range" min="0" max="360" step="5" x-model.number="deg">
                @error('ui_grad_deg') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Fonte</label>
                <select wire:model="ui_font">
                    <option value="">Padrão</option>
                    @foreach ($fonts as $font)
                        <option value="{{ $font }}">{{ $font }}</option>
                    @endforeach
                </select>
                @error('ui_font') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div style="height:46px;border-radius:12px;margin:8px 0 4px"
             :style="`background: linear-gradient(${deg}deg, ${c1 || '#0d0f5e'} 0%, ${c2 || '#1a1a2e'} 100%)`"></div>
        <small style="opacity:.6">Pré-visualização. Sem a cor 1 o painel usa o visual padrão.</small>

        <div class="admin-form-actions">
            <button type="submit" class="admin-btn admin-btn--primary">Salvar tema</button>
            <button type="button" wire:click="resetTheme" class="admin-btn">Restaurar padrão</button>
        </div>
    </form>

    <form wire:submit="savePassword" class="admin-card admin-form">
        <h2>Trocar senha</h2>
        <div class="admin-field">
            <label>Senha atual</label>
            <input type="password" wire:model="current_password" autocomplete="current-password">
            @error('current_password') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label>Nova senha (mín. 8 caracteres)</label>
            <input type="password" wire:model="password" autocomplete="new-password">
            @error('password') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label>Confirmar nova senha</label>
            <input type="password" wire:model="password_confirmation" autocomplete="new-password">
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="admin-btn admin-btn--primary">Alterar senha</button>
        </div>
    </form>
</div>
