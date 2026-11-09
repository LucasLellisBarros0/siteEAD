{{-- Repeatable label/URL list bound to $path inside $content. Vars: $path, $title, $items, $withIcon (optional). --}}
<div class="admin-field">
    <label><strong>{{ $title }}</strong></label>
    <table class="admin-table">
        <thead><tr><th>Texto</th><th>Link</th>@if (!empty($withIcon))<th>Ícone</th>@endif<th></th></tr></thead>
        <tbody>
            @foreach ($items as $i => $item)
                <tr wire:key="{{ $path }}-{{ $i }}">
                    <td><input type="text" wire:model="content.{{ $path }}.{{ $i }}.label">
                        @error("content.{$path}.{$i}.label") <span class="admin-field-error">{{ $message }}</span> @enderror</td>
                    <td><input type="text" wire:model="content.{{ $path }}.{{ $i }}.url" placeholder="/pagina, #ancora ou https://"></td>
                    @if (!empty($withIcon))<td><x-admin.icon-picker model="content.{{ $path }}.{{ $i }}.icon" /></td>@endif
                    <td style="white-space:nowrap">
                        <button type="button" wire:click="moveRow('{{ $path }}', {{ $i }}, -1)" class="admin-btn admin-btn--sm" @disabled($loop->first)>↑</button>
                        <button type="button" wire:click="moveRow('{{ $path }}', {{ $i }}, 1)" class="admin-btn admin-btn--sm" @disabled($loop->last)>↓</button>
                        <button type="button" wire:click="removeRow('{{ $path }}', {{ $i }})" class="admin-btn admin-btn--sm admin-btn--danger">✕</button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <button type="button" wire:click="addRow('{{ $path }}')" class="admin-btn admin-btn--sm">+ Adicionar</button>
</div>
