@props([
    'label',
    'inline' => false,
    'type' => 'submit',
])
{{--
    Standard "save" action across every admin form: a round floating disk
    button that expands horizontally on :hover to reveal its label. Fixed to
    the bottom-right corner by default (pages with exactly one form on
    screen); pass `:inline="true"` on pages with more than one simultaneous
    form (a fixed FAB wouldn't tell you which one it submits).
--}}
<button
    type="{{ $type }}"
    title="{{ $label }}"
    wire:loading.attr="disabled"
    {{ $attributes->class(['fab-save', 'fab-save--inline' => $inline]) }}
>
    <i class="bi bi-floppy2-fill"></i><span class="fab-save__text">{{ $label }}</span>
</button>
