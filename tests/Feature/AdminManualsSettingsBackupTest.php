<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Services\BackupService;
use App\Livewire\Admin\Backup;
use App\Livewire\Admin\Logs;
use App\Livewire\Admin\Manuals;
use App\Livewire\Admin\Settings;
use App\Models\AuditLog;
use App\Models\Manual;
use App\Models\ManualCategory;
use App\Models\ManualPageConfig;
use App\Models\ManualVideo;
use App\Models\Modality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminManualsSettingsBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/manuals')->assertOk()->assertSee('Página de manuais');
        $this->get('/admin/settings')->assertOk()->assertSee('Alterar minha senha');
        $this->get('/admin/backup')->assertOk()->assertSee('Baixar backup');
    }

    public function test_manuals_crud_with_pdf_upload(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $component = Livewire::test(Manuals::class)
            ->set('category.category_key', 'Aluno!')
            ->set('category.title', 'Manual do Aluno')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $this->assertTrue(ManualCategory::query()->whereKey('aluno')->exists());

        $component->call('newManual', 'aluno')
            ->set('manual.title', 'Primeiro acesso')
            ->set('manualPdf', UploadedFile::fake()->create('guia.pdf', 200, 'application/pdf'))
            ->call('saveManual')
            ->assertHasNoErrors();

        $manual = Manual::sole();
        $this->assertSame('guia.pdf', $manual->pdf_filename);
        Storage::disk('public')->assertExists($manual->pdf_path);

        $component->call('newVideo', 'aluno')
            ->set('video.title', 'Tour pelo AVA')
            ->set('video.video_url', 'https://vimeo.com/123')
            ->call('saveVideo')
            ->assertHasNoErrors();
        $this->assertSame(1, ManualVideo::count());

        $component->set('pageTitle', 'Tutoriais')->call('savePageConfig')->assertHasNoErrors();
        $this->assertSame('Tutoriais', ManualPageConfig::find('title')->config_value);

        $pdf = $manual->pdf_path;
        $component->call('deleteCategory', 'aluno');
        $this->assertSame(0, Manual::count());
        $this->assertSame(0, ManualVideo::count());
        Storage::disk('public')->assertMissing($pdf);
    }

    public function test_user_can_change_own_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Settings::class)
            ->set('current_password', 'wrong')
            ->set('new_password', 'novaSenha123')
            ->set('new_password_confirmation', 'novaSenha123')
            ->call('changePassword')
            ->assertHasErrors('current_password');

        Livewire::test(Settings::class)
            ->set('current_password', 'password')
            ->set('new_password', 'novaSenha123')
            ->set('new_password_confirmation', 'novaSenha123')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('novaSenha123', $user->fresh()->password));
    }

    public function test_only_admin_can_clear_caches(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        Livewire::test(Settings::class)->call('clearCaches')->assertStatus(403);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(Settings::class)->call('clearCaches')->assertHasNoErrors()->assertOk();
    }

    public function test_logs_page_lists_and_filters_events(): void
    {
        AuditLog::create(['event_type' => 'login_success', 'severity' => 'info', 'user' => 'ana', 'description' => 'Login realizado']);
        AuditLog::create(['event_type' => 'login_blocked', 'severity' => 'warning', 'user' => 'bob', 'description' => 'Rate limit atingido']);

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        Livewire::test(Logs::class)->assertStatus(403);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(Logs::class)
            ->assertSee('login_success')
            ->assertSee('login_blocked')
            ->set('severity', 'warning')
            ->assertSee('login_blocked')
            ->assertDontSee('login_success');
    }

    public function test_backup_download_returns_zip(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(Backup::class)
            ->call('download')
            ->assertFileDownloaded(contentType: 'application/zip');
    }

    public function test_editor_cannot_access_backup(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));

        $this->get('/admin/backup')->assertForbidden();
    }

    public function test_backup_round_trip_restores_rows_and_files(): void
    {
        Storage::fake('public');
        $this->actingAs($admin = User::factory()->create());

        Storage::disk('public')->put('modalities/foto.jpg', 'jpeg-bytes');
        Modality::create(['title' => 'EAD', 'image_path' => 'modalities/foto.jpg', 'sort_order' => 1, 'active' => true]);

        $service = app(BackupService::class);
        $zip = $service->export();

        // Change state after the backup...
        Modality::query()->delete();
        Modality::create(['title' => 'Criada depois', 'sort_order' => 2, 'active' => true]);
        Storage::disk('public')->delete('modalities/foto.jpg');

        // ...then restore through the Livewire screen.
        Livewire::test(Backup::class)
            ->set('backupFile', UploadedFile::fake()->createWithContent('backup.zip', file_get_contents($zip)))
            ->call('restore')
            ->assertHasErrors('confirmed')
            ->set('confirmed', true)
            ->call('restore')
            ->assertHasNoErrors()
            ->assertSet('lastRestore.tables.modalities', 1);

        $this->assertSame(['EAD'], Modality::pluck('title')->all());
        Storage::disk('public')->assertExists('modalities/foto.jpg');
        // Users were not part of the restore (checkbox off) — the admin is untouched.
        $this->assertTrue(User::whereKey($admin->id)->exists());

        @unlink($zip);
    }

    public function test_legacy_backup_is_rejected_with_guidance(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'legacy');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('univag_backup_2025-01-01/manifest.json', json_encode(['version' => '1.4', 'tables' => []]));
        $zip->close();

        try {
            app(BackupService::class)->inspect($path);
            $this->fail('Expected legacy backup to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('legacy:import', $e->getMessage());
        } finally {
            @unlink($path);
        }
    }
}
