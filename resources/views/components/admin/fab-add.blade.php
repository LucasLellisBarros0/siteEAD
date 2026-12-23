@props([
    'label',
    'inline' => false,
    'href' => null,
    'type' => 'button',
])
{{--
    Standard "add new" action across the admin: a round green "+" button,
    same expand-on-hover mechanic as <x-admin.fab-save>. Pass `href` to
    navigate to a dedicated create page (e.g. banners); otherwise it renders
    a <button> — give it a `wire:click` attribute to reveal/reset an inline
    create form. `:inline="true"` for anything other than a page-level
    "create new record" action (a small contextual add button, e.g. "+
    Manual" inside one category) or when a <x-admin.fab-save> already owns
    the fixed bottom-right corner on the same screen.
--}}
@if ($href)
    <a href="{{ $href }}" title="{{ $label }}" {{ $attributes->class(['fab-add', 'fab-add--inline' => $inline]) }}>
        <i class="bi bi-plus-lg"></i><span class="fab-add__text">{{ $label }}</span>
    </a>
@else
    <button type="{{ $type }}" title="{{ $label }}" {{ $attributes->class(['fab-add', 'fab-add--inline' => $inline]) }}>
        <i class="bi bi-plus-lg"></i><span class="fab-add__text">{{ $label }}</span>
    </button>
@endif
