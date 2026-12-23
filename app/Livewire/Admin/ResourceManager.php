<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Shared\Events\AuditableAction;
use App\Livewire\Concerns\UsesAdminPaginationView;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * One generic admin CRUD screen, configured per resource via
 * config/admin_resources.php, reused across every "flat table" CMS
 * resource (modalities, news, contact cards, tutors, manual videos,
 * nivelamento) — see the config file's docblock
 * for why this replaces N near-identical Livewire components (DRY/SRP:
 * this class only orchestrates; field rendering lives in the Blade view,
 * persistence lives in the Eloquent model).
 */
#[Layout('components.layouts.admin')]
class ResourceManager extends Component
{
    use WithFileUploads;
    use WithPagination;
    use UsesAdminPaginationView;

    public string $resource;
    public array $config;

    /** The create/edit form is collapsed by default — revealed by the <x-admin.fab-add> button. */
    public bool $showForm = false;

    public ?int $editingId = null;
    public array $form = [];
    public array $uploads = [];

    /** File fields the admin asked to remove (only for fields declared 'removable'). */
    public array $removeFiles = [];

    /**
     * Optional page-level settings shown above the CRUD (config key "settings"),
     * stored in the site content JSON — e.g. the nivelamento hero title or the
     * contact form recipients. Keyed by the field's dotted content key with dots
     * replaced by "|" so Livewire doesn't nest them.
     */
    public array $settings = [];

    /** Bumped whenever the form is (re)loaded so wire:ignore'd widgets (TinyMCE) re-mount with the new value. */
    public int $formVersion = 0;

    public function mount(string $resource): void
    {
        $config = config("admin_resources.{$resource}");
        abort_unless($config, 404);

        $this->resource = $resource;
        $this->config = $config;
        $this->resetForm();

        $content = app(SiteContentRepositoryInterface::class);
        foreach ($config['settings'] ?? [] as $field) {
            $value = $content->get($field['key'], $field['default'] ?? null);
            $this->settings[self::settingId($field['key'])] = match ($field['type']) {
                'checkbox' => filter_var($value, FILTER_VALIDATE_BOOL),
                'emails' => implode("\n", (array) $value),
                default => (string) ($value ?? ''),
            };
        }
    }

    public function saveSettings(): void
    {
        $rules = [];
        $attributes = [];
        foreach ($this->config['settings'] ?? [] as $field) {
            $id = 'settings.' . self::settingId($field['key']);
            $attributes[$id] = mb_strtolower($field['label']);
            $rules[$id] = match ($field['type']) {
                'checkbox' => ['boolean'],
                'emails' => [function ($attribute, $value, $fail) {
                    foreach (self::lines((string) $value) as $email) {
                        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $fail("\"{$email}\" não é um e-mail válido.");
                        }
                    }
                }],
                default => [($field['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:' . ($field['max'] ?? 1000)],
            };
        }
        $this->validate($rules, [], $attributes);

        $content = app(SiteContentRepositoryInterface::class);
        foreach ($this->config['settings'] ?? [] as $field) {
            $value = $this->settings[self::settingId($field['key'])] ?? null;
            $content->set($field['key'], match ($field['type']) {
                'checkbox' => (bool) $value,
                'emails' => array_values(array_unique(self::lines((string) $value))),
                default => trim((string) $value),
            });
        }

        AuditableAction::dispatch("{$this->resource}.settings_updated", description: "Configurações de {$this->config['title']} salvas");
        session()->now('flash', ['message' => 'Configurações salvas.', 'type' => 'success']);
    }

    public static function settingId(string $key): string
    {
        return str_replace('.', '|', $key);
    }

    /** @return list<string> */
    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn ($l) => $l !== ''));
    }

    public function render()
    {
        $modelClass = $this->config['model'];
        $query = $modelClass::query();

        // 'order_by' is a column name (+ 'order_direction') or a list of [column, direction] pairs.
        $orderBy = $this->config['order_by'] ?? null;
        foreach (is_array($orderBy) ? $orderBy : ($orderBy ? [[$orderBy, $this->config['order_direction'] ?? 'asc']] : []) as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }

        $fields = collect($this->config['fields']);
        $listFields = $fields
            ->filter(fn ($f) => !in_array($f['type'], ['image', 'file', 'icon_set', 'checkbox', 'textarea', 'lines', 'rich'], true) && empty($f['list']))
            ->take($this->config['list_columns'] ?? 3)
            ->merge($fields->filter(fn ($f) => !empty($f['list'])))
            ->values()->all();

        return view('livewire.admin.resource-manager', [
            'items' => $query->paginate(15),
            'current' => $this->editingId ? $modelClass::find($this->editingId) : null,
            'hasActive' => collect($this->config['fields'])->contains('name', 'active'),
            'thumbField' => collect($this->config['fields'])->firstWhere('type', 'image'),
            'listFields' => $listFields,
            // Checkbox flags shown as an icon column (e.g. news "Tipo": featured star).
            'flagFields' => $fields->filter(fn ($f) => $f['type'] === 'checkbox' && isset($f['list_icons']))->values()->all(),
        ])->title($this->config['title']);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $model = $this->config['model']::findOrFail($id);
        $this->editingId = $id;
        $this->showForm = true;
        $this->form = [];

        $this->uploads = [];
        $this->removeFiles = [];
        $this->formVersion++;
        $this->resetValidation();

        foreach ($this->config['fields'] as $field) {
            if (in_array($field['type'], ['image', 'file'], true)) {
                continue; // existing file stays unless a new one is uploaded or it's removed
            }

            $value = $model->{$field['name']};
            $this->form[$field['name']] = match (true) {
                $field['type'] === 'lines' => implode("\n", (array) ($value ?? [])),
                // Carbon casts would leave <input type="date"> empty.
                $field['type'] === 'date' && $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                $field['type'] === 'icon_set' => self::iconSet($field, (array) ($value ?? [])),
                default => $value,
            };
        }
    }

    public function save(): void
    {
        $this->validate($this->rules(), [], $this->attributeNames());

        $modelClass = $this->config['model'];
        $model = $this->editingId ? $modelClass::findOrFail($this->editingId) : null;

        $attributes = [];
        $replacedFiles = [];
        foreach ($this->config['fields'] as $field) {
            $fieldAttributes = $this->resolveFieldValue($field);
            // A new upload or a removal frees the previous file on the public disk.
            if ($model && isset($field['path_field']) && array_key_exists($field['path_field'], $fieldAttributes) && $model->{$field['path_field']}) {
                $replacedFiles[] = $model->{$field['path_field']};
            }
            $attributes = array_merge($attributes, $fieldAttributes);
        }

        if ($model) {
            $model->update($attributes);
        } else {
            $model = $modelClass::create($attributes);
        }
        $this->enforceExclusiveFlags($model);
        if ($replacedFiles !== []) {
            Storage::disk('public')->delete($replacedFiles);
        }

        AuditableAction::dispatch(
            $this->editingId ? "{$this->resource}.updated" : "{$this->resource}.created",
            description: "Registro #{$model->id} salvo em {$this->config['title']}",
        );

        session()->now('flash', ['message' => 'Salvo com sucesso.', 'type' => 'success']);
        $this->resetForm();
        $this->showForm = false;
    }

    /** Quick on/off from the list (legacy "toggle" action on every CRUD screen). */
    public function toggle(int $id): void
    {
        $model = $this->config['model']::findOrFail($id);
        abort_unless(collect($this->config['fields'])->contains('name', 'active'), 400);
        $model->update(['active' => !$model->active]);
        AuditableAction::dispatch("{$this->resource}.toggled", description: "Registro #{$id} " . ($model->active ? 'ativado' : 'desativado') . " em {$this->config['title']}");
    }

    /** List action for an 'exclusive' flag (legacy news "⭐ Destaque"): set it here, clear it everywhere else. */
    public function markExclusive(string $fieldName, int $id): void
    {
        $field = collect($this->config['fields'])->firstWhere('name', $fieldName);
        abort_unless($field && ($field['exclusive'] ?? false), 400);

        $model = $this->config['model']::findOrFail($id);
        $model->update([$fieldName => true]);
        $this->enforceExclusiveFlags($model);

        AuditableAction::dispatch("{$this->resource}.{$fieldName}", description: "Registro #{$id} marcado como " . mb_strtolower($field['list_label'] ?? $fieldName) . " em {$this->config['title']}");
        session()->now('flash', ['message' => $field['exclusive_title'] ?? 'Marcado.', 'type' => 'success']);
    }

    /** Only one row may carry an 'exclusive' checkbox (e.g. one featured news item). */
    private function enforceExclusiveFlags(Model $model): void
    {
        foreach ($this->config['fields'] as $field) {
            if (($field['exclusive'] ?? false) && $model->{$field['name']}) {
                $model->newQuery()->whereKeyNot($model->getKey())->where($field['name'], true)->update([$field['name'] => false]);
            }
        }
    }

    public function delete(int $id): void
    {
        $model = $this->config['model']::findOrFail($id);
        $files = collect($this->config['fields'])->pluck('path_field')->filter()->map(fn ($f) => $model->{$f})->filter()->all();
        $model->delete();
        Storage::disk('public')->delete($files);

        AuditableAction::dispatch("{$this->resource}.deleted", 'warning', description: "Registro #{$id} removido de {$this->config['title']}");

        session()->now('flash', ['message' => 'Removido com sucesso.', 'type' => 'success']);
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->uploads = [];
        $this->removeFiles = [];
        $this->form = [];
        $this->formVersion++;

        foreach ($this->config['fields'] as $field) {
            $this->form[$field['name']] = match (true) {
                // Legacy forms defaulted to "Ativo", to order = current count and (news) to today's date.
                ($field['default'] ?? null) === 'today' => now()->toDateString(),
                array_key_exists('default', $field) => $field['default'],
                $field['type'] === 'checkbox' => $field['name'] === 'active',
                $field['name'] === 'sort_order' => $this->config['model']::count(),
                $field['type'] === 'icon_set' => self::iconSet($field, []),
                default => '',
            };
        }
        $this->resetValidation();
    }

    private function rules(): array
    {
        $rules = [];
        foreach ($this->config['fields'] as $field) {
            if (in_array($field['type'], ['image', 'file'], true)) {
                // 'file' fields must declare their allowed types: an arbitrary upload on the
                // public disk (HTML/SVG) would be stored XSS.
                $rules["uploads.{$field['name']}"] = $field['type'] === 'image'
                    ? 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:' . ($field['max_kb'] ?? 5120)
                    : 'nullable|file|mimes:' . ($field['mimes'] ?? 'pdf') . '|max:' . ($field['max_kb'] ?? 10240);
                continue;
            }

            if ($field['type'] === 'icon_set') {
                foreach (array_keys($field['sections']) as $section) {
                    $rules["form.{$field['name']}.{$section}.icon"] = ['nullable', 'regex:/^bi-[a-z0-9-]+$/'];
                    $rules["form.{$field['name']}.{$section}.color"] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
                }
                continue;
            }

            // Extra per-field rules from config: strings, or class names of ValidationRule objects
            // (no closures — config/ may be cached in production).
            $extra = array_map(
                fn ($rule) => is_string($rule) && class_exists($rule) ? new $rule() : $rule,
                (array) ($field['rules'] ?? []),
            );
            $rules["form.{$field['name']}"] = [($field['required'] ?? false) ? 'required' : 'nullable', ...$extra];
        }

        return $rules;
    }

    /** Human field names for validation messages ("o campo título…", not "form.title"). */
    private function attributeNames(): array
    {
        $names = [];
        foreach ($this->config['fields'] as $field) {
            $prefix = in_array($field['type'], ['image', 'file'], true) ? 'uploads' : 'form';
            $names["{$prefix}.{$field['name']}"] = mb_strtolower($field['label']);
        }

        return $names;
    }

    /** icon_set value: every configured section with its icon + color (defaults filled in). */
    private static function iconSet(array $field, array $value): array
    {
        $set = [];
        foreach ($field['sections'] as $section => $default) {
            $set[$section] = [
                'icon' => (string) ($value[$section]['icon'] ?? '') ?: $default['icon'],
                'color' => (string) ($value[$section]['color'] ?? '') ?: $default['color'],
            ];
        }

        return $set;
    }

    /** @return array<string, mixed> attributes contributed by this one field */
    private function resolveFieldValue(array $field): array
    {
        $name = $field['name'];

        if (in_array($field['type'], ['image', 'file'], true)) {
            /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null $upload */
            $upload = $this->uploads[$name] ?? null;
            if (!$upload) {
                // "Remover" ticked (field declared 'removable'): clear the path (+ filename).
                if (($field['removable'] ?? false) && !empty($this->removeFiles[$name]) && $this->editingId) {
                    return [$field['path_field'] => null] + (isset($field['filename_field']) ? [$field['filename_field'] => null] : []);
                }

                return [];
            }

            $path = $upload->store($field['folder'], 'public');
            $attributes = [$field['path_field'] => $path];
            if (isset($field['filename_field'])) {
                $attributes[$field['filename_field']] = $upload->getClientOriginalName();
            }

            return $attributes;
        }

        if ($field['type'] === 'lines') {
            return [$name => array_values(array_filter(array_map('trim', explode("\n", (string) $this->form[$name]))))];
        }

        if ($field['type'] === 'checkbox') {
            return [$name => (bool) $this->form[$name]];
        }

        if ($field['type'] === 'icon_set') {
            return [$name => self::iconSet($field, (array) $this->form[$name])];
        }

        $value = $this->form[$name];
        if ($value === '' || $value === null) {
            // Legacy stored empty as 0 / '' — sort_order and e.g. news.author are NOT NULL.
            return [$name => match ($field['type']) {
                'number' => 0,
                'date', 'select' => null,
                default => '',
            }];
        }

        return [$name => $value];
    }
}
