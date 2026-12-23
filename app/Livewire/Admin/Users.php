<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Users extends Component
{
    /** The create/edit form is collapsed by default — revealed by the <x-admin.fab-add> button. */
    public bool $showForm = false;

    public ?int $editingId = null;
    public string $username = '';
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $role = 'editor';
    public bool $active = true;

    public function mount(): void
    {
        Gate::authorize('manage-users');
    }

    public function render()
    {
        return view('livewire.admin.users', ['users' => User::query()->orderBy('username')->get()]);
    }

    public function create(): void
    {
        $this->reset(['editingId', 'username', 'name', 'email', 'password', 'password_confirmation']);
        $this->resetValidation();
        $this->role = 'editor';
        $this->active = true;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editingId = $id;
        $this->username = $user->username;
        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->password = '';
        $this->role = $user->role;
        $this->active = $user->active;
        $this->showForm = true;
    }

    /** Resets the form and hides it again — distinct from create(), which resets it but keeps it open. */
    public function cancel(): void
    {
        $this->create();
        $this->showForm = false;
    }

    public function save(): void
    {
        $this->validate([
            'username' => 'required|string|max:100|unique:users,username,' . $this->editingId,
            // Legacy: e-mail obrigatório na criação; duplicado gera mensagem amigável (não erro de SQL).
            'email' => [$this->editingId ? 'nullable' : 'required', 'email', 'max:255', 'unique:users,email,' . $this->editingId],
            'password' => [$this->editingId ? 'nullable' : 'required', 'min:8', 'confirmed'],
            'role' => 'required|in:admin,editor',
        ], [
            'email.unique' => 'Este e-mail já está em uso por outro usuário.',
            'password.confirmed' => 'A confirmação de senha não confere.',
        ], ['username' => 'usuário', 'password' => 'senha']);

        if ($this->editingId === auth()->id() && ($this->role !== 'admin' || !$this->active)) {
            $this->addError('role', 'Você não pode rebaixar nem desativar o seu próprio usuário.');

            return;
        }
        if ($this->editingId && ($this->role !== 'admin' || !$this->active) && $this->isLastActiveAdmin($this->editingId)) {
            $this->addError('role', 'Este é o único administrador ativo — crie ou ative outro admin antes.');

            return;
        }

        $attributes = [
            'username' => $this->username,
            'name' => $this->name ?: $this->username,
            'email' => $this->email ?: null,
            'role' => $this->role,
            'active' => $this->active,
        ];

        if ($this->password !== '') {
            $attributes['password'] = Hash::make($this->password);
        }

        if ($this->editingId) {
            User::findOrFail($this->editingId)->update($attributes);
        } else {
            $attributes['password'] = Hash::make($this->password);
            User::create($attributes);
        }

        AuditableAction::dispatch('users_updated', description: "Usuário '{$this->username}' salvo");
        if ($this->editingId && $this->password !== '') {
            AuditableAction::dispatch('password_reset', 'warning', description: "Senha do usuário '{$this->username}' redefinida");
        }
        session()->now('flash', ['message' => 'Usuário salvo com sucesso.', 'type' => 'success']);
        $this->create();
        $this->showForm = false;
    }

    public function delete(int $id): void
    {
        if ($id === auth()->id()) {
            $this->addError('editingId', 'Você não pode remover seu próprio usuário.');

            return;
        }

        if ($this->isLastActiveAdmin($id)) {
            $this->addError('editingId', 'Não é possível excluir o único administrador ativo.');

            return;
        }

        User::findOrFail($id)->delete();
        AuditableAction::dispatch('users_updated', 'warning', description: "Usuário #{$id} removido");
        session()->now('flash', ['message' => 'Usuário removido.', 'type' => 'success']);
    }

    private function isLastActiveAdmin(int $id): bool
    {
        $user = User::find($id);

        return $user && $user->role === 'admin' && $user->active
            && User::query()->where('role', 'admin')->where('active', true)->count() === 1;
    }
}
