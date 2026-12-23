<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ForgotPassword;
use App\Livewire\Admin\ResetPassword;
use App\Models\User;
use App\Notifications\AdminResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_are_reachable_for_guests(): void
    {
        $this->get('/admin/esqueci-senha')->assertOk();
        $this->get('/admin/redefinir-senha/abc?email=a@b.com')->assertOk();
        $this->get('/admin/login')->assertSee('Esqueci minha senha');
    }

    public function test_active_user_receives_the_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@univag.edu.br']);

        Livewire::test(ForgotPassword::class)
            ->set('email', 'ana@univag.edu.br')
            ->call('send')
            ->assertSet('sent', true);

        Notification::assertSentTo($user, AdminResetPassword::class);
    }

    public function test_unknown_and_inactive_emails_look_identical_and_get_nothing(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'off@univag.edu.br', 'active' => false]);

        $unknown = Livewire::test(ForgotPassword::class)->set('email', 'nobody@univag.edu.br')->call('send');
        $inactive = Livewire::test(ForgotPassword::class)->set('email', 'off@univag.edu.br')->call('send');

        $unknown->assertSet('sent', true)->assertHasNoErrors();
        $inactive->assertSet('sent', true)->assertHasNoErrors();
        Notification::assertNothingSent();
    }

    public function test_request_is_rate_limited(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'ana@univag.edu.br']);

        $component = Livewire::test(ForgotPassword::class);
        for ($i = 0; $i < 5; $i++) {
            $component->set('sent', false)->set('email', 'ana@univag.edu.br')->call('send');
        }
        $component->set('sent', false)->set('email', 'ana@univag.edu.br')->call('send')->assertHasErrors('email');
    }

    public function test_valid_token_resets_the_password_once(): void
    {
        $user = User::factory()->create(['email' => 'ana@univag.edu.br', 'password' => Hash::make('old-password')]);
        $token = Password::createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'ana@univag.edu.br')
            ->set('password', 'new-password-1')
            ->set('password_confirmation', 'new-password-1')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));

        // Token is single-use.
        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'ana@univag.edu.br')
            ->set('password', 'another-pass-2')
            ->set('password_confirmation', 'another-pass-2')
            ->call('save')
            ->assertHasErrors('email');
        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_invalid_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@univag.edu.br', 'password' => Hash::make('old-password')]);

        Livewire::test(ResetPassword::class, ['token' => 'bogus'])
            ->set('email', 'ana@univag.edu.br')
            ->set('password', 'new-password-1')
            ->set('password_confirmation', 'new-password-1')
            ->call('save')
            ->assertHasErrors('email');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'ana@univag.edu.br', 'password' => Hash::make('old-password')]);
        $token = Password::createToken($user);

        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'ana@univag.edu.br')
            ->set('password', 'new-password-1')
            ->set('password_confirmation', 'new-password-1')
            ->call('save')
            ->assertHasErrors('email');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_inactive_user_cannot_use_a_token(): void
    {
        $user = User::factory()->create(['email' => 'ana@univag.edu.br', 'password' => Hash::make('old-password')]);
        $token = Password::createToken($user);
        $user->update(['active' => false]);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'ana@univag.edu.br')
            ->set('password', 'new-password-1')
            ->set('password_confirmation', 'new-password-1')
            ->call('save')
            ->assertHasErrors('email');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_weak_or_unconfirmed_password_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'ana@univag.edu.br']);
        $token = Password::createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'ana@univag.edu.br')
            ->set('password', 'short')
            ->set('password_confirmation', 'short')
            ->call('save')
            ->assertHasErrors('password');

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'ana@univag.edu.br')
            ->set('password', 'long-enough-1')
            ->set('password_confirmation', 'different-1')
            ->call('save')
            ->assertHasErrors('password');
    }

    public function test_mail_contains_the_reset_link(): void
    {
        $user = User::factory()->create(['email' => 'ana@univag.edu.br']);

        $mail = (new AdminResetPassword('tok123'))->toMail($user);

        $this->assertStringContainsString('/admin/redefinir-senha/tok123', $mail->actionUrl);
        $this->assertStringContainsString('email=ana%40univag.edu.br', $mail->actionUrl);
    }
}
