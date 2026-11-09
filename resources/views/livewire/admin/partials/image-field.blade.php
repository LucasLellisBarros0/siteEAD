{{-- Image as URL text + optional upload that fills the URL. Vars: $path (dotted path to the image field inside $content), $label. --}}
@php $uploadKey = str_replace('.', '|', $path); $current = data_get($content, $path); @endphp
<div class="admin-field">
    <label>{{ $label }}</label>
    @if ($current)<img src="{{ $current }}" alt="" style="max-width:160px;max-height:90px;display:block;margin-bottom:.35rem;object-fit:cover">@endif
    <input type="text" wire:model.blur="content.{{ $path }}" placeholder="URL da imagem">
    <input type="file" wire:model="imageUploads.{{ $uploadKey }}" accept="image/*">
    <div wire:loading wire:target="imageUploads.{{ $uploadKey }}"><small>Enviando…</small></div>
    @error("imageUploads.{$uploadKey}") <span class="admin-field-error">{{ $message }}</span> @enderror
</div>
