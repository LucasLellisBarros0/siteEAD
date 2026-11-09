{{-- Named site image/file upload (SiteContentEditor::NAMED_UPLOADS). Vars: $key, $namedUrls. Saved as soon as picked. --}}
@php
    $cfg = \App\Livewire\Admin\SiteContentEditor::NAMED_UPLOADS[$key];
    $url = $namedUrls[$key] ?? null;
    $isPdf = $cfg['mimes'] === 'pdf';
    $accept = collect(explode(',', $cfg['mimes']))->map(fn ($e) => '.' . $e)->implode(',');
@endphp
<div class="admin-field" wire:key="named-{{ $key }}">
    <label>{{ $cfg['label'] }}</label>
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        @if ($url && !$isPdf)
            <img src="{{ $url }}" alt="{{ $cfg['label'] }}" style="max-height:64px;max-width:200px;padding:6px;border-radius:8px;background:repeating-conic-gradient(#e5e7eb 0 25%,#fff 0 50%) 0 0/14px 14px">
        @elseif ($url)
            <a href="{{ $url }}" target="_blank" rel="noopener" class="admin-btn admin-btn--sm admin-btn--secondary"><i class="bi bi-file-earmark-pdf"></i> Ver PDF atual</a>
        @else
            <span style="opacity:.5;font-size:.85rem"><i class="bi {{ $isPdf ? 'bi-file-earmark' : 'bi-image' }}"></i> nenhum arquivo</span>
        @endif
        <label class="admin-btn admin-btn--sm admin-btn--primary" style="cursor:pointer">
            <i class="bi bi-upload"></i> {{ $url ? 'Trocar' : 'Enviar' }}
            <input type="file" wire:model="named.{{ $key }}" accept="{{ $accept }}" style="display:none">
        </label>
        @if ($url)
            <button type="button" wire:click="removeNamed('{{ $key }}')" wire:confirm="Remover {{ mb_strtolower($cfg['label']) }}?" class="admin-btn admin-btn--sm admin-btn--danger"><i class="bi bi-trash3"></i> Remover</button>
        @endif
        <span wire:loading wire:target="named.{{ $key }}"><small>Enviando…</small></span>
    </div>
    <small style="opacity:.6">{{ $cfg['help'] }} Formatos: {{ strtoupper(str_replace(',', ', ', $cfg['mimes'])) }}.</small>
    @error("named.{$key}") <span class="admin-field-error">{{ $message }}</span> @enderror
</div>
