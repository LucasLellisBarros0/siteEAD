@props(['model', 'prefix' => true])
{{--
    Bootstrap Icons picker field (port of the legacy iconPickerOpen()), bound to a
    Livewire property. Stores "bi-telephone" by default (legacy format for top links,
    social links and cards); pass :prefix="false" to store just "telephone" (legacy
    format for the WhatsApp button and AVA steps). The modal lives once in the admin
    layout (admin.partials.icon-picker-modal); icons are served locally from
    public/vendor/bootstrap-icons (npm run icons:publish).
--}}
<div class="admin-icon-picker-field" style="display:flex;align-items:center;gap:6px"
     x-data="{ icon: $wire.entangle(@js($model)), prefix: @js((bool) $prefix) }">
    <button type="button" class="admin-icon-preview" :data-empty="icon ? '' : '1'" style="cursor:pointer"
            :title="icon || 'Escolher ícone'"
            @click="$dispatch('open-icon-picker', { current: icon, set: (name) => icon = name ? (prefix ? 'bi-' + name : name) : '' })">
        <i x-show="icon" :class="'bi ' + (icon && icon.startsWith('bi-') ? icon : 'bi-' + icon) + ' admin-icon-preview__icon'"></i>
    </button>
    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" title="Escolher ícone"
            @click="$dispatch('open-icon-picker', { current: icon, set: (name) => icon = name ? (prefix ? 'bi-' + name : name) : '' })">
        <i class="bi bi-grid-3x3-gap-fill"></i>
    </button>
    <small x-text="icon ? icon.replace(/^bi-/, '') : 'sem ícone'" style="opacity:.6"></small>
</div>
