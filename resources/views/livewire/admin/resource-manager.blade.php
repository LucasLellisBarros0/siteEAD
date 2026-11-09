<div>
    <h1 class="admin-page-title">{{ $config['title'] }}</h1>
    @include('admin.partials.flash')

    @if (!empty($config['settings']))
        <form wire:submit="saveSettings" class="admin-card admin-form">
            <h2>{{ $config['settings_title'] ?? 'Configurações da página' }}</h2>
            @foreach ($config['settings'] as $field)
                @php $sid = \App\Livewire\Admin\ResourceManager::settingId($field['key']); @endphp
                <div class="admin-field">
                    @if ($field['type'] === 'checkbox')
                        <label><input type="checkbox" wire:model="settings.{{ $sid }}"> {{ $field['label'] }}</label>
                    @else
                        <label>{{ $field['label'] }}</label>
                        @if (in_array($field['type'], ['textarea', 'emails'], true))
                            <textarea wire:model="settings.{{ $sid }}" rows="3" @if ($field['type'] === 'emails') placeholder="um e-mail por linha" @endif></textarea>
                        @else
                            <input type="text" wire:model="settings.{{ $sid }}" placeholder="{{ $field['placeholder'] ?? '' }}">
                        @endif
                    @endif
                    @if (!empty($field['help']))<small style="opacity:.6">{{ $field['help'] }}</small>@endif
                    @error("settings.{$sid}") <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
            @endforeach
            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Salvar configurações</button>
            </div>
        </form>
    @endif

    <form wire:submit="save" class="admin-card admin-form" enctype="multipart/form-data" id="resource-form">
        <h2>{{ $editingId ? 'Editar' : 'Novo' }}</h2>

        @foreach ($config['fields'] as $field)
            <div class="admin-field" wire:key="field-{{ $field['name'] }}">
                @if ($field['type'] === 'checkbox')
                    <label><input type="checkbox" wire:model="form.{{ $field['name'] }}"> {{ $field['label'] }}</label>
                @else
                    <label>{{ $field['label'] }}</label>
                @endif

                @switch($field['type'])
                    @case('textarea')
                        <textarea wire:model="form.{{ $field['name'] }}" rows="4" placeholder="{{ $field['placeholder'] ?? '' }}"></textarea>
                        @break

                    @case('rich')
                        <div wire:key="rich-{{ $field['name'] }}-{{ $formVersion }}">
                            <x-admin.rich-editor model="form.{{ $field['name'] }}" :value="$form[$field['name']] ?? ''" :height="$field['height'] ?? 380" />
                        </div>
                        @break

                    @case('lines')
                        <textarea wire:model="form.{{ $field['name'] }}" rows="3" placeholder="{{ $field['placeholder'] ?? 'Um item por linha' }}"></textarea>
                        @break

                    @case('select')
                        <select wire:model="form.{{ $field['name'] }}">
                            <option value="">—</option>
                            @foreach ($field['options'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @break

                    @case('checkbox')
                        @break

                    @case('date')
                        <input type="date" wire:model="form.{{ $field['name'] }}">
                        @break

                    @case('number')
                        <input type="number" wire:model="form.{{ $field['name'] }}">
                        @break

                    @case('icon_set')
                        <table class="admin-table" style="max-width:640px">
                            <thead><tr><th>Seção</th><th>Ícone</th><th>Cor</th></tr></thead>
                            <tbody>
                                @foreach ($field['sections'] as $section => $default)
                                    <tr wire:key="iconset-{{ $section }}">
                                        <td>
                                            <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;color:#fff;margin-right:6px;background:{{ $form[$field['name']][$section]['color'] ?? $default['color'] }}">
                                                <i class="bi {{ $form[$field['name']][$section]['icon'] ?? $default['icon'] }}"></i>
                                            </span>{{ $default['label'] }}
                                        </td>
                                        <td><x-admin.icon-picker model="form.{{ $field['name'] }}.{{ $section }}.icon" /></td>
                                        <td><input type="color" wire:model.live="form.{{ $field['name'] }}.{{ $section }}.color" style="width:44px;height:30px;padding:2px"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break

                    @case('image')
                    @case('file')
                        @php $currentPath = $current?->{$field['path_field']}; @endphp
                        @if ($currentPath && empty($removeFiles[$field['name']]) && !isset($uploads[$field['name']]))
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                                @if ($field['type'] === 'image')
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($currentPath) }}" alt="" style="max-height:70px;max-width:140px;border-radius:6px;object-fit:cover">
                                @else
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($currentPath) }}" target="_blank" rel="noopener" class="admin-btn admin-btn--sm admin-btn--secondary">
                                        <i class="bi bi-file-earmark"></i> {{ isset($field['filename_field']) ? ($current->{$field['filename_field']} ?: 'arquivo atual') : 'arquivo atual' }}</a>
                                @endif
                                <small style="opacity:.6">Arquivo atual — envie outro para substituir.</small>
                            </div>
                        @endif
                        @if (isset($uploads[$field['name']]) && $field['type'] === 'image' && !$errors->has("uploads.{$field['name']}"))
                            <img src="{{ $uploads[$field['name']]->temporaryUrl() }}" alt="" style="max-height:70px;max-width:140px;border-radius:6px;object-fit:cover;display:block;margin-bottom:6px">
                        @endif
                        <input type="file" wire:model="uploads.{{ $field['name'] }}"
                               @if ($field['type'] === 'image') accept="image/*" @elseif (isset($field['mimes'])) accept="{{ collect(explode(',', $field['mimes']))->map(fn ($e) => '.' . $e)->implode(',') }}" @endif>
                        @if (($field['removable'] ?? false) && $currentPath)
                            <label style="display:block;margin-top:4px;font-size:.82rem"><input type="checkbox" wire:model.live="removeFiles.{{ $field['name'] }}"> Remover {{ mb_strtolower($field['label']) }} ao salvar</label>
                        @endif
                        @break

                    @default
                        <input type="text" wire:model="form.{{ $field['name'] }}" placeholder="{{ $field['placeholder'] ?? '' }}">
                @endswitch

                @if (!empty($field['help']))<small style="display:block;opacity:.6">{{ $field['help'] }}</small>@endif
                @error("form.{$field['name']}") <span class="admin-field-error">{{ $message }}</span> @enderror
                @error("uploads.{$field['name']}") <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
        @endforeach

        <div class="admin-form-actions">
            <button type="submit" class="admin-btn admin-btn--primary" wire:loading.attr="disabled">Salvar</button>
            @if ($editingId)
                <button type="button" wire:click="cancel" class="admin-btn">Cancelar</button>
            @endif
        </div>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    @if ($thumbField)<th>Imagem</th>@endif
                    @foreach ($listFields as $field)
                        <th>{{ $field['list_label'] ?? $field['label'] }}</th>
                    @endforeach
                    @foreach ($flagFields as $field)
                        <th>{{ $field['list_label'] ?? $field['label'] }}</th>
                    @endforeach
                    @if ($hasActive)<th>Status</th>@endif
                    <th class="admin-table-actions">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr wire:key="row-{{ $item->id }}" @if ($hasActive && !$item->active) style="opacity:.55" @endif>
                        @if ($thumbField)
                            <td>
                                @if ($item->{$thumbField['path_field']})
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($item->{$thumbField['path_field']}) }}" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:6px;display:block">
                                @else
                                    <span style="display:inline-flex;width:64px;height:44px;border:1.5px dashed #d1d5db;border-radius:6px;align-items:center;justify-content:center;opacity:.5"><i class="bi bi-image"></i></span>
                                @endif
                            </td>
                        @endif
                        @foreach ($listFields as $field)
                            @php
                                $v = $item->{$field['name']};
                                $shown = match (true) {
                                    $v instanceof \DateTimeInterface => $v->format('d/m/Y'),
                                    is_array($v) => implode(', ', $v),
                                    $field['type'] === 'select' => $field['options'][$v] ?? (string) $v,
                                    default => (string) $v,
                                };
                            @endphp
                            <td>{{ \Illuminate\Support\Str::limit($shown, 60) }}</td>
                        @endforeach
                        @foreach ($flagFields as $field)
                            <td><i class="bi {{ $item->{$field['name']} ? $field['list_icons'][0] : $field['list_icons'][1] }}" style="{{ $item->{$field['name']} ? 'color:#f59e0b' : 'opacity:.4' }}" title="{{ $item->{$field['name']} ? $field['list_label'] ?? '' : '' }}"></i></td>
                        @endforeach
                        @if ($hasActive)
                            <td><span class="admin-badge {{ $item->active ? 'admin-badge--active' : 'admin-badge--inactive' }}">{{ $item->active ? 'Ativo' : 'Inativo' }}</span></td>
                        @endif
                        <td class="admin-table-actions">
                            <div class="admin-td-actions">
                                @if ($hasActive)
                                    <button type="button" wire:click="toggle({{ $item->id }})" class="admin-btn admin-btn--icon {{ $item->active ? 'admin-btn--warning' : 'admin-btn--success' }}" title="{{ $item->active ? 'Desativar' : 'Ativar' }}"><i class="bi {{ $item->active ? 'bi-eye-slash' : 'bi-eye' }}"></i></button>
                                @endif
                                @foreach ($flagFields as $field)
                                    @if (($field['exclusive'] ?? false) && !$item->{$field['name']})
                                        <button type="button" wire:click="markExclusive('{{ $field['name'] }}', {{ $item->id }})" class="admin-btn admin-btn--icon admin-btn--warning" title="{{ $field['exclusive_title'] ?? $field['label'] }}"><i class="bi {{ $field['list_icons'][0] }}"></i></button>
                                    @endif
                                @endforeach
                                <button type="button" wire:click="edit({{ $item->id }})" onclick="document.getElementById('resource-form').scrollIntoView({behavior:'smooth'})" class="admin-btn admin-btn--icon admin-btn--primary" title="Editar"><i class="bi bi-pencil-square"></i></button>
                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Remover este registro? Esta ação não pode ser desfeita." class="admin-btn admin-btn--icon admin-btn--danger" title="Excluir"><i class="bi bi-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="99">Nenhum registro ainda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $items->links() }}
</div>
