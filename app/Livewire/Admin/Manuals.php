<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Services\SiteImageUploader;
use App\Domain\Cms\Support\NamedImage;
use App\Domain\Shared\Events\AuditableAction;
use App\Models\Manual;
use App\Models\ManualCategory;
use App\Models\ManualPageConfig;
use App\Models\ManualVideo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Port of legacy admin/manuals.php: one screen combining the manuals page
 * config (title, intro, banner), categories, manuals (PDF upload/link or
 * video) and per-category videos — they're edited together because the
 * public /manuals page renders them together.
 */
#[Layout('components.layouts.admin')]
class Manuals extends Component
{
    use WithFileUploads;

    // Page config
    public string $pageTitle = '';
    public string $pageIntro = '';
    public $banner = null;

    // Category form
    public ?string $editingCategory = null;
    public array $category = [];

    // Manual form
    public ?int $editingManualId = null;
    public array $manual = [];
    public $manualImage = null;
    public $manualPdf = null;

    // Video form
    public ?int $editingVideoId = null;
    public array $video = [];

    public function mount(): void
    {
        $config = ManualPageConfig::query()->pluck('config_value', 'config_key');
        $this->pageTitle = (string) $config->get('title', 'Manuais e Tutoriais');
        $this->pageIntro = (string) $config->get('intro', '');

        $this->resetCategory();
        $this->resetManual();
        $this->resetVideo();
    }

    public function render()
    {
        return view('livewire.admin.manuals', [
            'categories' => ManualCategory::with(['manuals', 'videos'])->orderBy('sort_order')->get(),
            'bannerUrl' => NamedImage::url('manuals_banner'),
        ]);
    }

    // ── Page config ──────────────────────────────────────────────────────

    public function savePageConfig(SiteImageUploader $uploader): void
    {
        $this->validate([
            'pageTitle' => 'required|string|max:255',
            'pageIntro' => 'nullable|string|max:5000',
            'banner' => 'nullable|image|max:5120',
        ]);

        foreach (['title' => $this->pageTitle, 'intro' => $this->pageIntro] as $key => $value) {
            ManualPageConfig::query()->updateOrCreate(['config_key' => $key], ['config_value' => $value]);
        }

        if ($this->banner) {
            $uploader->store('manuals_banner', $this->banner);
            $this->banner = null;
        }

        AuditableAction::dispatch('manuals.page_config_updated', description: 'Configuração da página de manuais salva');
        $this->flash('Configurações da página salvas.');
    }

    // ── Categories ───────────────────────────────────────────────────────

    public function editCategory(string $key): void
    {
        $category = ManualCategory::findOrFail($key);
        $this->editingCategory = $key;
        $this->category = $category->only(['category_key', 'title', 'manuals_title', 'videos_title', 'sort_order']);
    }

    public function saveCategory(): void
    {
        $this->category['category_key'] = Str::of((string) ($this->category['category_key'] ?? ''))
            ->lower()->replaceMatches('/[^a-z0-9_\-]/', '')->toString();

        $this->validate([
            'category.category_key' => $this->editingCategory
                ? 'required'
                : ['required', 'max:50', Rule::unique('manual_categories', 'category_key')],
            'category.title' => 'required|string|max:255',
            'category.manuals_title' => 'nullable|string|max:255',
            'category.videos_title' => 'nullable|string|max:255',
            'category.sort_order' => 'nullable|integer',
        ], [], ['category.category_key' => 'chave', 'category.title' => 'título']);

        $attributes = [
            'title' => $this->category['title'],
            'manuals_title' => $this->category['manuals_title'] ?: null,
            'videos_title' => $this->category['videos_title'] ?: null,
            'sort_order' => (int) ($this->category['sort_order'] ?? 0),
        ];

        if ($this->editingCategory) {
            ManualCategory::findOrFail($this->editingCategory)->update($attributes);
        } else {
            ManualCategory::create(['category_key' => $this->category['category_key']] + $attributes);
        }

        AuditableAction::dispatch('manuals.category_saved', description: "Categoria '{$this->category['title']}' salva");
        $this->flash('Categoria salva.');
        $this->resetCategory();
    }

    public function deleteCategory(string $key): void
    {
        $category = ManualCategory::with('manuals')->findOrFail($key);
        $category->manuals->each(fn (Manual $m) => $this->deleteManualFiles($m));
        $category->delete(); // manuals/videos cascade via FK

        AuditableAction::dispatch('manuals.category_deleted', 'warning', description: "Categoria '{$key}' e seus manuais removidos");
        $this->flash('Categoria e seus manuais foram excluídos.');
        $this->resetCategory();
    }

    public function resetCategory(): void
    {
        $this->editingCategory = null;
        $this->category = ['category_key' => '', 'title' => '', 'manuals_title' => '', 'videos_title' => '', 'sort_order' => 0];
        $this->resetValidation();
    }

    // ── Manuals ──────────────────────────────────────────────────────────

    public function newManual(string $categoryKey): void
    {
        $this->resetManual();
        $this->manual['category'] = $categoryKey;
    }

    public function editManual(int $id): void
    {
        $manual = Manual::findOrFail($id);
        $this->resetManual();
        $this->editingManualId = $id;
        $this->manual = $manual->only(['category', 'title', 'description', 'media_type', 'pdf_url', 'video_url', 'sort_order']);
    }

    public function saveManual(): void
    {
        $this->validate([
            'manual.category' => ['required', Rule::exists('manual_categories', 'category_key')],
            'manual.title' => 'required|string|max:255',
            'manual.description' => 'nullable|string',
            'manual.media_type' => 'required|in:pdf,video',
            'manual.pdf_url' => 'nullable|url|max:2000',
            'manual.video_url' => 'nullable|url|max:2000',
            'manual.sort_order' => 'nullable|integer',
            'manualImage' => 'nullable|image|max:5120',
            'manualPdf' => 'nullable|file|mimes:pdf|max:51200',
        ], [], ['manual.title' => 'título', 'manual.category' => 'categoria', 'manualPdf' => 'PDF']);

        $model = $this->editingManualId ? Manual::findOrFail($this->editingManualId) : new Manual();

        $model->fill([
            'category' => $this->manual['category'],
            'title' => $this->manual['title'],
            'description' => $this->manual['description'] ?: null,
            'media_type' => $this->manual['media_type'],
            'pdf_url' => $this->manual['pdf_url'] ?: null,
            'video_url' => $this->manual['video_url'] ?: null,
            'sort_order' => (int) ($this->manual['sort_order'] ?? 0),
        ]);

        if ($this->manualImage) {
            $this->replaceFile($model, 'image_path', 'image_filename', $this->manualImage, 'manuals/images');
        }
        if ($this->manualPdf) {
            $this->replaceFile($model, 'pdf_path', 'pdf_filename', $this->manualPdf, 'manuals/pdfs');
        }

        $model->save();

        AuditableAction::dispatch(
            $this->editingManualId ? 'manuals.updated' : 'manuals.created',
            description: "Manual #{$model->id} '{$model->title}' salvo",
        );
        $this->flash($this->editingManualId ? 'Manual atualizado.' : 'Manual lançado.');
        $this->resetManual();
    }

    public function removeManualPdf(int $id): void
    {
        $manual = Manual::findOrFail($id);
        if ($manual->pdf_path) {
            Storage::disk('public')->delete($manual->pdf_path);
        }
        $manual->update(['pdf_path' => null, 'pdf_filename' => null]);
        $this->flash('PDF removido do manual.');
    }

    public function deleteManual(int $id): void
    {
        $manual = Manual::findOrFail($id);
        $this->deleteManualFiles($manual);
        $manual->delete();

        AuditableAction::dispatch('manuals.deleted', 'warning', description: "Manual #{$id} removido");
        $this->flash('Manual removido.');
        if ($this->editingManualId === $id) {
            $this->resetManual();
        }
    }

    public function resetManual(): void
    {
        $this->editingManualId = null;
        $this->manual = ['category' => '', 'title' => '', 'description' => '', 'media_type' => 'pdf', 'pdf_url' => '', 'video_url' => '', 'sort_order' => 0];
        $this->manualImage = null;
        $this->manualPdf = null;
        $this->resetValidation();
    }

    // ── Videos ───────────────────────────────────────────────────────────

    public function newVideo(string $categoryKey): void
    {
        $this->resetVideo();
        $this->video['category'] = $categoryKey;
    }

    public function editVideo(int $id): void
    {
        $this->resetVideo();
        $this->editingVideoId = $id;
        $this->video = ManualVideo::findOrFail($id)->only(['category', 'title', 'video_url', 'sort_order']);
    }

    public function saveVideo(): void
    {
        $this->validate([
            'video.category' => ['required', Rule::exists('manual_categories', 'category_key')],
            'video.title' => 'required|string|max:255',
            'video.video_url' => 'nullable|url|max:2000',
            'video.sort_order' => 'nullable|integer',
        ], [], ['video.title' => 'título']);

        $attributes = [
            'category' => $this->video['category'],
            'title' => $this->video['title'],
            'video_url' => $this->video['video_url'] ?: null,
            'sort_order' => (int) ($this->video['sort_order'] ?? 0),
        ];

        $this->editingVideoId
            ? ManualVideo::findOrFail($this->editingVideoId)->update($attributes)
            : ManualVideo::create($attributes);

        AuditableAction::dispatch('manuals.video_saved', description: "Vídeo '{$attributes['title']}' salvo");
        $this->flash('Vídeo salvo.');
        $this->resetVideo();
    }

    public function deleteVideo(int $id): void
    {
        ManualVideo::findOrFail($id)->delete();
        AuditableAction::dispatch('manuals.video_deleted', 'warning', description: "Vídeo #{$id} removido");
        $this->flash('Vídeo removido.');
    }

    public function resetVideo(): void
    {
        $this->editingVideoId = null;
        $this->video = ['category' => '', 'title' => '', 'video_url' => '', 'sort_order' => 0];
        $this->resetValidation();
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function replaceFile(Manual $model, string $pathField, string $nameField, $upload, string $folder): void
    {
        if ($model->{$pathField}) {
            Storage::disk('public')->delete($model->{$pathField});
        }
        $model->{$pathField} = $upload->store($folder, 'public');
        $model->{$nameField} = $upload->getClientOriginalName();
    }

    private function deleteManualFiles(Manual $manual): void
    {
        Storage::disk('public')->delete(array_filter([$manual->image_path, $manual->pdf_path]));
    }

    private function flash(string $message, string $type = 'success'): void
    {
        session()->now('flash', ['message' => $message, 'type' => $type]);
    }
}
