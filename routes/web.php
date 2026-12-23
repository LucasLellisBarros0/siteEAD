<?php

use App\Livewire\Admin\Backup;
use App\Livewire\Admin\BannerForm;
use App\Livewire\Admin\Banners;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Profile;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\Logs;
use App\Livewire\Admin\Manuals as AdminManuals;
use App\Livewire\Admin\ResourceManager;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\SiteContentEditor;
use App\Livewire\Admin\Users;
use App\Livewire\Admin\Zoom\BulkUpload;
use App\Livewire\Admin\Zoom\MeetingsPanel;
use App\Livewire\Public\AvaGuideIndex;
use App\Livewire\Public\CalendarIndex;
use App\Livewire\Public\ContactIndex;
use App\Livewire\Public\FaqIndex;
use App\Livewire\Public\Home;
use App\Livewire\Public\Manuals;
use App\Livewire\Public\NivelamentoIndex;
use App\Livewire\Public\NewsShow;
use App\Livewire\Public\PageShow;
use App\Livewire\Public\SobreIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ── Público ──────────────────────────────────────────────────────────────
Route::get('/', Home::class)->name('home');
Route::get('/ava-guide', AvaGuideIndex::class)->name('ava-guide');
Route::get('/calendar', CalendarIndex::class)->name('calendar');
Route::get('/contact', ContactIndex::class)->name('contact');
Route::get('/faq', FaqIndex::class)->name('faq');
Route::get('/manuals', Manuals::class)->name('manuals.index');
Route::get('/nivelamento', NivelamentoIndex::class)->name('nivelamento');
Route::get('/sobre', SobreIndex::class)->name('sobre');
// Legacy router format (/page?slug=x): keep old links and bookmarks working.
Route::get('/page', function (\Illuminate\Http\Request $request) {
    $slug = (string) $request->query('slug', '');
    abort_unless(preg_match('/^[a-z0-9-]+$/', $slug), 404);

    return redirect()->route('page.show', $slug, 301);
});
Route::get('/page/{slug}', PageShow::class)->where('slug', '[a-z0-9-]+')->name('page.show');
Route::get('/noticias/{news}', NewsShow::class)->whereNumber('news')->name('news.show');

// Admin-provided custom SCSS, compiled (legacy /custom-style).
Route::get('/custom-style', function (\App\Domain\Cms\Services\CustomCodeService $code) {
    return response($code->css(), 200, ['Content-Type' => 'text/css; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
})->name('custom-style');

// ── Admin: login/logout ──────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', Login::class)->name('admin.login');
    Route::get('/admin/esqueci-senha', \App\Livewire\Admin\ForgotPassword::class)->name('admin.password.request');
    Route::get('/admin/redefinir-senha/{token}', \App\Livewire\Admin\ResetPassword::class)->name('admin.password.reset');
});

Route::post('/admin/logout', function () {
    \App\Domain\Shared\Events\AuditableAction::dispatch('logout', description: 'Logout realizado');
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('admin.login');
})->middleware('auth')->name('admin.logout');

// ── Admin: área autenticada ──────────────────────────────────────────────
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', Dashboard::class)->name('admin.dashboard');
    Route::get('/profile', Profile::class)->name('admin.profile');
    Route::post('/editor-upload', \App\Http\Controllers\Admin\EditorUploadController::class)->name('admin.editor.upload');
    Route::get('/banners', Banners::class)->name('admin.banners.index');
    Route::get('/banners/create', BannerForm::class)->name('admin.banners.create');
    Route::get('/banners/{id}/edit', BannerForm::class)->name('admin.banners.edit');
    Route::get('/content', SiteContentEditor::class)->name('admin.content.edit');
    Route::get('/pages', \App\Livewire\Admin\Pages::class)->name('admin.pages.index');
    Route::get('/sobre', \App\Livewire\Admin\Sobre::class)->name('admin.sobre.edit');
    Route::get('/ava-guide', \App\Livewire\Admin\AvaGuide::class)->name('admin.ava-guide.edit');
    Route::get('/users', Users::class)->name('admin.users.index');

    // Resources genéricos (ver config/admin_resources.php + App\Livewire\Admin\ResourceManager)
    Route::get('/modalities', ResourceManager::class)->defaults('resource', 'modalities')->name('admin.modalities.index');
    Route::get('/news', ResourceManager::class)->defaults('resource', 'news')->name('admin.news.index');
    Route::get('/calendar', \App\Livewire\Admin\Calendar::class)->name('admin.calendar.index');
    Route::get('/faq', \App\Livewire\Admin\Faqs::class)->name('admin.faq.index');
    Route::get('/contact', ResourceManager::class)->defaults('resource', 'contact-cards')->name('admin.contact.index');
    Route::get('/tutors', ResourceManager::class)->defaults('resource', 'tutors')->name('admin.tutors.index');
    Route::get('/nivelamento', ResourceManager::class)->defaults('resource', 'nivelamento')->name('admin.nivelamento.index');
    Route::get('/manual-videos', ResourceManager::class)->defaults('resource', 'manual-videos')->name('admin.manual-videos.index');

    Route::get('/manuals', AdminManuals::class)->name('admin.manuals.index');
    Route::get('/settings', Settings::class)->name('admin.settings.edit');
    Route::get('/logs', Logs::class)->name('admin.logs.index');
    Route::get('/backup', Backup::class)->name('admin.backup.index');

    // Módulo Zoom
    Route::get('/zoom/bulk', BulkUpload::class)->name('admin.zoom.bulk');
    Route::get('/zoom/meetings', MeetingsPanel::class)->name('admin.zoom.meetings');
});
