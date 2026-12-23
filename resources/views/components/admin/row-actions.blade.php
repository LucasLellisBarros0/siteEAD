@props([
    'editUrl' => null,
    'editClick' => null,
    'deleteClick' => null,
    'deleteConfirm' => 'Remover este registro? Esta ação não pode ser desfeita.',
    'toggleClick' => null,
    'active' => null,
    // DOM id to smooth-scroll to once the edit click resolves — for pages where the
    // form is a hidden/collapsed section that only mounts after $editClick runs.
    'scrollTo' => null,
])
{{--
    Standard "Ações" column for every admin list table: icon-only round
    buttons (pencil = editar, trash = excluir, eye = ativar/desativar),
    matching the pattern already used on /admin/news. `$before` is an
    optional named slot for a page-specific action that goes first (e.g. a
    "ver página"/"abrir link" button); the default slot appends anything
    after excluir.
--}}
<div class="admin-td-actions">
    {{ $before ?? '' }}

    @if ($toggleClick)
        <button type="button" wire:click="{{ $toggleClick }}"
                class="admin-btn admin-btn--icon {{ $active ? 'admin-btn--warning' : 'admin-btn--success' }}"
                title="{{ $active ? 'Desativar' : 'Ativar' }}">
            <i class="bi {{ $active ? 'bi-eye-slash' : 'bi-eye' }}"></i>
        </button>
    @endif

    @if ($editUrl)
        <a href="{{ $editUrl }}" class="admin-btn admin-btn--icon admin-btn--primary" title="Editar"><i class="bi bi-pencil-square"></i></a>
    @elseif ($editClick && $scrollTo)
        {{-- $wire calls return a promise in Livewire 3 — chain the scroll so it runs
             after the (now-visible) form actually mounts, not on the stale pre-click DOM. --}}
        <button type="button" x-on:click="$wire.{{ $editClick }}.then(() => document.getElementById('{{ $scrollTo }}')?.scrollIntoView({behavior:'smooth'}))" class="admin-btn admin-btn--icon admin-btn--primary" title="Editar"><i class="bi bi-pencil-square"></i></button>
    @elseif ($editClick)
        <button type="button" wire:click="{{ $editClick }}" class="admin-btn admin-btn--icon admin-btn--primary" title="Editar"><i class="bi bi-pencil-square"></i></button>
    @endif

    @if ($deleteClick)
        <button type="button" wire:click="{{ $deleteClick }}" wire:confirm="{{ $deleteConfirm }}" class="admin-btn admin-btn--icon admin-btn--danger" title="Excluir"><i class="bi bi-trash"></i></button>
    @endif

    {{ $slot ?? '' }}
</div>
