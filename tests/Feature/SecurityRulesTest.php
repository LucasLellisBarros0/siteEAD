<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Shared\Events\AuditableAction;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\ResourceManager;
use App\Livewire\Admin\Users;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->create(['username' => 'inativo', 'active' => false]);

        Livewire::test(Login::class)
            ->set('identifier', 'inativo')->set('password', 'password')
            ->call('login')
            ->assertHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_deactivated_user_session_is_revoked(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $user->update(['active' => false]);
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_rate_limit_blocks_by_ip_across_usernames(): void
    {
        foreach (range(1, 5) as $i) {
            Livewire::test(Login::class)->set('identifier', "user{$i}")->set('password', 'x')->call('login');
        }

        User::factory()->create(['username' => 'real']);
        Livewire::test(Login::class)
            ->set('identifier', 'real')->set('password', 'password')
            ->call('login')
            ->assertSee('Muitas tentativas');
        $this->assertGuest();
    }

    public function test_last_active_admin_is_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        // Can't demote yourself.
        Livewire::test(Users::class)->call('edit', $admin->id)->set('role', 'editor')->call('save')->assertHasErrors('role');

        // Demoting the other admin is fine while there are two...
        Livewire::test(Users::class)->call('edit', $other->id)->set('role', 'editor')->call('save')->assertHasNoErrors();
        $this->assertSame('editor', $other->fresh()->role);

        // ...but now $admin is the last active admin: can't deactivate nor delete it.
        Livewire::test(Users::class)->call('edit', $admin->id)->set('active', false)->call('save')->assertHasErrors('role');
        Livewire::test(Users::class)->call('delete', $admin->id)->assertHasErrors('editingId');
        $this->assertTrue($admin->fresh()->active);
    }

    public function test_new_user_requires_unique_email_and_password_confirmation(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'usado@univag.edu.br']));

        Livewire::test(Users::class)
            ->set('username', 'novo')->set('email', 'usado@univag.edu.br')
            ->set('password', 'senha12345')->set('password_confirmation', 'diferente')
            ->call('save')
            ->assertHasErrors(['email' => 'unique', 'password' => 'confirmed']);
    }

    public function test_audit_log_records_user_synchronously(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'auditado']));

        AuditableAction::dispatch('teste', description: 'x');

        $this->assertSame('auditado', AuditLog::query()->where('event_type', 'teste')->value('user'));
    }

    public function test_edital_rejects_non_pdf(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(ResourceManager::class, ['resource' => 'nivelamento'])
            ->set('form.title', 'Curso')->set('form.ementa', 'Ementa')
            ->set('uploads.edital', UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>'))
            ->call('save')
            ->assertHasErrors('uploads.edital');
    }
}
