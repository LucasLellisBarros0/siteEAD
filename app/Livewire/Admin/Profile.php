<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "Meu perfil": every logged-in user (editor included) sets their own avatar,
 * admin theme and password. In the legacy these lived on the users screen, which
 * here is admin-only — so editors would otherwise have no way to change them.
 */
#[Layout('components.layouts.admin')]
class Profile extends Component
{
    use WithFileUploads;

    public $avatar = null;

    public string $ui_color = '';
    public string $ui_color_2 = '';
    public int $ui_grad_deg = 135;
    public string $ui_font = '';

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = $this->user();
        $this->ui_color = (string) $user->ui_color;
        $this->ui_color_2 = (string) $user->ui_color_2;
        $this->ui_grad_deg = (int) ($user->ui_grad_deg ?? 135);
        $this->ui_font = (string) $user->ui_font;
    }

    public function render()
    {
        return view('livewire.admin.profile', ['user' => $this->user(), 'fonts' => User::ALLOWED_FONTS])->title('Meu perfil');
    }

    /** Uploads as soon as the file is picked (legacy: 2 MB, JPG/PNG/WebP/GIF). */
    public function updatedAvatar(): void
    {
        $this->validate(['avatar' => 'image|mimes:jpg,jpeg,png,webp,gif|max:2048'], [], ['avatar' => 'foto']);

        $user = $this->user();
        $old = $user->avatar_path;
        $user->update(['avatar_path' => $this->avatar->store('avatars', 'public')]);
        if ($old) {
            Storage::disk('public')->delete($old);
        }
        $this->avatar = null;

        AuditableAction::dispatch('profile_updated', description: 'Foto de perfil alterada');
        $this->reloadWith('Foto atualizada.');
    }

    public function removeAvatar(): void
    {
        $user = $this->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }
        $this->reloadWith('Foto removida.');
    }

    public function saveTheme(): void
    {
        $this->validate([
            'ui_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'ui_color_2' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'ui_grad_deg' => ['required', 'integer', 'between:0,360'],
            'ui_font' => ['nullable', Rule::in(User::ALLOWED_FONTS)],
        ], [], ['ui_color' => 'cor 1', 'ui_color_2' => 'cor 2', 'ui_grad_deg' => 'ângulo', 'ui_font' => 'fonte']);

        $this->user()->update([
            'ui_color' => $this->ui_color ?: null,
            'ui_color_2' => $this->ui_color_2 ?: null,
            'ui_grad_deg' => $this->ui_grad_deg,
            'ui_font' => $this->ui_font ?: null,
        ]);

        $this->reloadWith('Tema salvo.');
    }

    public function resetTheme(): void
    {
        $this->user()->update(['ui_color' => null, 'ui_color_2' => null, 'ui_grad_deg' => 135, 'ui_font' => null]);
        $this->reloadWith('Tema padrão restaurado.');
    }

    public function savePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'A senha atual está incorreta.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'password.different' => 'A nova senha precisa ser diferente da atual.',
        ], ['current_password' => 'senha atual', 'password' => 'nova senha']);

        $this->user()->update(['password' => Hash::make($this->password)]);
        $this->reset(['current_password', 'password', 'password_confirmation']);

        AuditableAction::dispatch('password_changed', 'warning', description: 'Usuário trocou a própria senha');
        session()->now('flash', ['message' => 'Senha alterada.', 'type' => 'success']);
    }

    /** Avatar and theme live in the layout (topbar, colors, font), which Livewire doesn't re-render: reload the page. */
    private function reloadWith(string $message): void
    {
        session()->flash('flash', ['message' => $message, 'type' => 'success']);
        $this->redirectRoute('admin.profile');
    }

    private function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
