<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Livewire\Admin\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UsersAdminItem6Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_editor_sets_own_avatar_and_it_shows_in_topbar(): void
    {
        $editor = User::factory()->create(['role' => 'editor', 'username' => 'ana', 'name' => 'Ana']);
        $this->actingAs($editor);

        $this->get(route('admin.profile'))->assertOk()->assertSee('Meu perfil');

        Livewire::test(Profile::class)
            ->set('avatar', UploadedFile::fake()->image('big.jpg')->size(3000))
            ->assertHasErrors('avatar');

        Livewire::test(Profile::class)
            ->set('avatar', UploadedFile::fake()->image('me.png', 200, 200))
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.profile'));

        $first = $editor->fresh()->avatar_path;
        Storage::disk('public')->assertExists($first);
        $this->get(route('admin.dashboard'))->assertSee('class="admin-topbar__avatar"', false)->assertSee($editor->fresh()->avatarUrl(), false);

        // Replacing deletes the old file; removing clears it and falls back to the initial.
        Livewire::test(Profile::class)->set('avatar', UploadedFile::fake()->image('new.png'));
        Storage::disk('public')->assertMissing($first);
        Livewire::test(Profile::class)->call('removeAvatar');
        $this->assertNull($editor->fresh()->avatar_path);
        $this->get(route('admin.dashboard'))->assertSeeInOrder(['admin-topbar__avatar', 'A', '</a>'], false);
    }

    public function test_theme_validation_and_layout_output(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('ui_color', 'red')->set('ui_font', 'Comic Sans')->set('ui_grad_deg', 400)
            ->call('saveTheme')
            ->assertHasErrors(['ui_color', 'ui_font', 'ui_grad_deg']);

        Livewire::test(Profile::class)
            ->set('ui_color', '#112233')->set('ui_color_2', '')->set('ui_grad_deg', 90)->set('ui_font', 'Poppins')
            ->call('saveTheme')->assertHasNoErrors();

        $this->get(route('admin.dashboard'))
            ->assertSee('.admin-topbar { background: linear-gradient(90deg,#112233 0%,#1a1a2e 100%) !important; }', false)
            ->assertSee('family=Poppins:wght', false);

        Livewire::test(Profile::class)->call('resetTheme');
        $this->get(route('admin.dashboard'))->assertDontSee('linear-gradient(90deg', false)->assertDontSee('family=Poppins', false);
    }

    public function test_change_own_password_requires_current(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-antiga-1')]);
        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->set('current_password', 'errada')->set('password', 'nova-senha-1')->set('password_confirmation', 'nova-senha-1')
            ->call('savePassword')->assertHasErrors('current_password');

        Livewire::test(Profile::class)
            ->set('current_password', 'senha-antiga-1')->set('password', 'nova-senha-1')->set('password_confirmation', 'nova-senha-1')
            ->call('savePassword')->assertHasNoErrors();
        $this->assertTrue(Hash::check('nova-senha-1', $user->fresh()->password));
    }

    public function test_dashboard_counts_banners_and_pages(): void
    {
        $content = app(SiteContentRepositoryInterface::class);
        $content->set('hero.slides', [
            ['id' => 'a', 'image' => 'x.jpg', 'active' => true],
            ['id' => 'b', 'image' => 'y.jpg', 'active' => false],
            ['id' => 'c', 'image' => 'z.jpg', 'active' => true],
        ]);
        $content->set('pages', ['p1' => ['title' => 'P1'], 'p2' => ['title' => 'P2']]);
        $this->actingAs(User::factory()->create(['role' => 'editor']));

        $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#Total de banners</h2>\s*<strong>3</strong>#', $html);
        $this->assertMatchesRegularExpression('#Banners ativos</h2>\s*<strong>2</strong>#', $html);
        $this->assertMatchesRegularExpression('#Páginas internas</h2>\s*<strong>2</strong>#', $html);
        $this->assertStringNotContainsString('>Usuários</h2>', $html); // editors don't see the users card
    }

    public function test_login_has_password_toggle_and_back_link(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertSee('admin-login__pw-eye', false)
            ->assertSee('Voltar ao site');
    }

    public function test_security_headers(): void
    {
        $response = $this->get('/');
        $response->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $csp);

        config(['security.csp_report_only' => true]);
        $this->get('/')->assertHeaderMissing('Content-Security-Policy')->assertHeader('Content-Security-Policy-Report-Only');
    }

    public function test_forwarded_for_is_ignored_without_trusted_proxies(): void
    {
        $this->get('/', ['X-Forwarded-For' => '203.0.113.9']);
        $this->assertNotSame('203.0.113.9', request()->ip());
    }
}
