<div>
    <h1 class="admin-page-title">Página Sobre</h1>
    @include('admin.partials.flash')

    {{-- Imagem de fundo --}}
    <section class="admin-panel" style="margin-bottom:20px">
        <div class="admin-panel__header">
            <h2>Imagem de Fundo</h2>
            <p style="margin:4px 0 0;font-size:.85rem;opacity:.6">Imagem exibida em tela cheia no topo da página. Recomendado: mínimo 1920×1080px, JPG ou WebP.</p>
        </div>
        @if ($heroUrl)
            <div style="margin-bottom:16px;border-radius:12px;overflow:hidden;max-height:260px">
                <img src="{{ $heroUrl }}" alt="Hero atual" style="width:100%;height:260px;object-fit:cover;display:block">
            </div>
        @else
            <div style="height:160px;border-radius:12px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;margin-bottom:16px;gap:12px;opacity:.5">
                <i class="bi bi-image" style="font-size:2.5rem"></i><span style="font-size:.9rem">Nenhuma imagem cadastrada</span>
            </div>
        @endif
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <label class="admin-btn admin-btn--primary" style="cursor:pointer">
                <i class="bi bi-upload"></i> {{ $heroUrl ? 'Trocar imagem' : 'Enviar imagem' }}
                <input type="file" wire:model="hero" accept="image/jpeg,image/png,image/webp" style="display:none">
            </label>
            <span wire:loading wire:target="hero"><small>Enviando…</small></span>
            @if ($heroUrl)
                <button type="button" wire:click="removeHero" wire:confirm="Remover a imagem de fundo?" class="admin-btn admin-btn--danger"><i class="bi bi-trash3"></i> Remover</button>
            @endif
            <a href="{{ route('sobre') }}" target="_blank" rel="noopener" class="admin-btn admin-btn--secondary"><i class="bi bi-eye"></i> Ver página</a>
        </div>
        @error('hero') <span class="admin-field-error">{{ $message }}</span> @enderror
    </section>

    {{-- Slides --}}
    <section class="admin-panel" style="margin-bottom:20px">
        <div class="admin-panel__header">
            <h2>Slides do Painel Lateral ({{ count($slides) }}/{{ \App\Livewire\Admin\Sobre::MAX_SLIDES }})</h2>
            <p style="margin:4px 0 0;font-size:.85rem;opacity:.6">Imagens que aparecem em slideshow (troca a cada 5s) na coluna esquerda da página. Recomendado: mínimo 1920×1080px. Máximo 10 slides. Sem slides, usa a imagem de fundo.</p>
        </div>
        @if ($slides)
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin-bottom:16px">
                @foreach ($slides as $key => $url)
                    <div wire:key="{{ $key }}" style="position:relative;border-radius:10px;overflow:hidden;aspect-ratio:16/9;background:#f3f4f6">
                        <img src="{{ $url }}" alt="{{ $key }}" style="width:100%;height:100%;object-fit:cover;display:block">
                        <button type="button" wire:click="deleteSlide('{{ $key }}')" wire:confirm="Remover este slide?"
                                class="admin-btn admin-btn--icon admin-btn--danger" style="position:absolute;top:6px;right:6px" title="Remover"><i class="bi bi-trash3"></i></button>
                    </div>
                @endforeach
            </div>
        @endif
        @if (count($slides) < \App\Livewire\Admin\Sobre::MAX_SLIDES)
            <label class="admin-btn admin-btn--primary" style="cursor:pointer">
                <i class="bi bi-plus-lg"></i> Adicionar slide
                <input type="file" wire:model="slide" accept="image/jpeg,image/png,image/webp" style="display:none">
            </label>
            <span wire:loading wire:target="slide"><small>Enviando…</small></span>
        @else
            <small style="opacity:.6">Máximo de {{ \App\Livewire\Admin\Sobre::MAX_SLIDES }} slides atingido — remova um para adicionar outro.</small>
        @endif
        @error('slide') <span class="admin-field-error">{{ $message }}</span> @enderror
    </section>

    {{-- Texto --}}
    <form wire:submit="saveText" class="admin-panel" id="sobre-form">
        <div class="admin-panel__header"><h2>Conteúdo</h2></div>
        <div class="admin-field">
            <label>Título <small style="opacity:.6">(quebras de linha são respeitadas)</small></label>
            <textarea wire:model="title" rows="2"></textarea>
            @error('title') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label>Subtítulo <small style="opacity:.6">aparece abaixo do título no hero</small></label>
            <input type="text" wire:model="subtitle">
        </div>
        <div class="admin-field">
            <label>Conteúdo (painel da direita)</label>
            <x-admin.rich-editor model="content_html" :value="$content_html" />
        </div>
        <button type="submit" class="fab-save" title="Salvar" wire:loading.attr="disabled">
            <i class="bi bi-floppy2-fill"></i><span class="fab-save__text">Salvar conteúdo</span>
        </button>
    </form>
</div>
