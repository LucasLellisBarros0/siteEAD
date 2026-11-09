<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_user_can_log_in_with_username_and_see_dashboard(): void
    {
        User::factory()->create(['username' => 'admin', 'password' => \Illuminate\Support\Facades\Hash::make('secret123')]);

        Livewire::test(\App\Livewire\Admin\Login::class)
            ->set('identifier', 'admin')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_invalid_credentials_show_an_error(): void
    {
        User::factory()->create(['username' => 'admin', 'password' => \Illuminate\Support\Facades\Hash::make('secret123')]);

        Livewire::test(\App\Livewire\Admin\Login::class)
            ->set('identifier', 'admin')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_only_admin_role_can_manage_users(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)->get('/admin/users')->assertForbidden();
    }
}
