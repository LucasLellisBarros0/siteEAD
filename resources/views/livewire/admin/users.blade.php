<div>
    <h1 class="admin-page-title">Usuários</h1>
    @include('admin.partials.flash')

    @unless ($showForm)
        <x-admin.fab-add label="Adicionar usuário" wire:click="create" />
    @endunless

    @if ($showForm)
    <form wire:submit="save" class="admin-card admin-form" id="user-form">
        <h2>{{ $editingId ? 'Editar' : 'Novo' }} usuário</h2>

        <div class="admin-form-grid">
            <div class="admin-field">
                <label>Usuário</label>
                <input type="text" wire:model="username">
                @error('username') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Nome</label>
                <input type="text" wire:model="name">
            </div>
        </div>
        <div class="admin-form-grid">
            <div class="admin-field">
                <label>E-mail</label>
                <input type="text" wire:model="email">
                @error('email') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Papel</label>
                <select wire:model="role">
                    <option value="admin">Admin</option>
                    <option value="editor">Editor</option>
                </select>
                @error('role') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="admin-form-grid">
            <div class="admin-field">
                <label>Senha {{ $editingId ? '(deixe em branco para manter)' : '' }}</label>
                <input type="password" wire:model="password">
                @error('password') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Confirmar senha</label>
                <input type="password" wire:model="password_confirmation" autocomplete="new-password">
            </div>
        </div>
        <div class="admin-field">
            <label><input type="checkbox" wire:model="active"> Ativo</label>
        </div>

        <div class="admin-form-actions">
            <button type="button" wire:click="cancel" class="admin-btn">Cancelar</button>
        </div>
        <x-admin.fab-save label="Salvar usuário" />
    </form>
    @endif

    @error('editingId') <div class="admin-flash admin-flash--error">{{ $message }}</div> @enderror
    <table class="admin-table">
        <thead><tr><th style="width:56px"></th><th>Usuário</th><th>E-mail</th><th>Papel</th><th>Ativo</th><th></th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>
                        @if ($user->avatarUrl())
                            <img class="user-avatar-sm" src="{{ $user->avatarUrl() }}" alt="">
                        @else
                            <span class="user-avatar-placeholder">{{ $user->initial() }}</span>
                        @endif
                    </td>
                    <td>{{ $user->username }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role }}</td>
                    <td>{{ $user->active ? 'Sim' : 'Não' }}</td>
                    <td>
                        <x-admin.row-actions
                            edit-click="edit({{ $user->id }})"
                            delete-click="delete({{ $user->id }})"
                            delete-confirm="Remover este usuário?"
                            scroll-to="user-form"
                        />
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
