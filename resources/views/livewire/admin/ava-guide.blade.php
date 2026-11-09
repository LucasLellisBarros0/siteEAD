<div>
    <h1 class="admin-page-title">Como Acessar o AVA</h1>
    @include('admin.partials.flash')

    <form wire:submit="save">
        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2>Página</h2>
                <label><input type="checkbox" wire:model="enabled"> Página ativa
                    <small style="opacity:.6">(desativada, <code>/ava-guide</code> responde "não encontrada")</small></label>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px">
                <div class="admin-field">
                    <label>Título da Página</label>
                    <input type="text" wire:model="title" placeholder="Como Acessar o AVA">
                    @error('title') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Subtítulo</label>
                    <input type="text" wire:model="subtitle" placeholder="Siga os passos abaixo...">
                </div>
            </div>
            <a href="{{ route('ava-guide') }}" target="_blank" rel="noopener" class="admin-btn admin-btn--secondary"><i class="bi bi-eye"></i> Ver página</a>
        </section>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2>Passos</h2>
                <button type="button" wire:click="addStep" class="admin-btn admin-btn--success admin-btn--sm"><i class="bi bi-plus-circle"></i> Adicionar Passo</button>
            </div>

            @forelse ($steps as $i => $step)
                @php $imgUrl = $imageUrls[$step['img_key']] ?? null; @endphp
                <div wire:key="step-{{ $step['img_key'] }}" style="display:grid;grid-template-columns:auto 1fr 1fr auto;gap:12px;align-items:start;padding:14px;background:#f8f9ff;border-radius:12px;margin-bottom:10px">
                    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
                        <span style="font-size:.7rem;font-weight:700;color:#6b7280">Passo {{ $i + 1 }}</span>
                        <label class="admin-img-upload__preview" style="width:100px;height:80px;border-radius:10px;overflow:hidden;cursor:pointer" title="Upload imagem ou GIF">
                            @if ($imgUrl)
                                <img src="{{ $imgUrl }}" alt="" style="width:100%;height:100%;object-fit:cover">
                            @else
                                <i class="bi bi-image" style="font-size:1.6rem;opacity:.35"></i>
                            @endif
                            <input type="file" wire:model="stepImages.{{ $step['img_key'] }}" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <span wire:loading wire:target="stepImages.{{ $step['img_key'] }}"><small>Enviando…</small></span>
                        @if ($imgUrl)
                            <button type="button" wire:click="removeImage('{{ $step['img_key'] }}')" wire:confirm="Remover a imagem deste passo?" class="admin-btn admin-btn--sm">remover</button>
                        @endif
                        <small style="font-size:.62rem;opacity:.45;text-align:center;line-height:1.3">GIF, PNG<br>JPG, WebP</small>
                        @error("stepImages.{$step['img_key']}") <span class="admin-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px">
                        <div class="admin-field">
                            <label>Título do Passo</label>
                            <input type="text" wire:model="steps.{{ $i }}.title" placeholder="Ex: Ative seu login">
                            @error("steps.{$i}.title") <span class="admin-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="admin-field">
                            <label>Texto do Botão <small style="opacity:.5">(opcional — só aparece com texto E URL)</small></label>
                            <input type="text" wire:model="steps.{{ $i }}.cta_label" placeholder="Ex: Acessar AVA">
                        </div>
                        <div class="admin-field">
                            <label>URL do Botão</label>
                            <input type="text" wire:model="steps.{{ $i }}.cta_url" placeholder="https://...">
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px">
                        <div class="admin-field">
                            <label>Descrição</label>
                            <textarea wire:model="steps.{{ $i }}.description" rows="6"></textarea>
                        </div>
                        <div class="admin-field">
                            <label>Ícone <small style="opacity:.5">(exibido quando o passo não tem imagem)</small></label>
                            <x-admin.icon-picker model="steps.{{ $i }}.icon" :prefix="false" />
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:6px;margin-top:22px">
                        <button type="button" wire:click="moveStep({{ $i }}, -1)" class="admin-btn admin-btn--icon" title="Subir" @disabled($loop->first)><i class="bi bi-arrow-up"></i></button>
                        <button type="button" wire:click="moveStep({{ $i }}, 1)" class="admin-btn admin-btn--icon" title="Descer" @disabled($loop->last)><i class="bi bi-arrow-down"></i></button>
                        <button type="button" wire:click="removeStep({{ $i }})" class="admin-btn admin-btn--icon admin-btn--danger" title="Remover passo"><i class="bi bi-trash3-fill"></i></button>
                    </div>
                </div>
            @empty
                <p style="opacity:.6">Nenhum passo. A página pública mostra "Passos em breve".</p>
            @endforelse
        </section>

        <button type="submit" class="fab-save" title="Salvar" wire:loading.attr="disabled">
            <i class="bi bi-floppy2-fill"></i><span class="fab-save__text">Salvar guia</span>
        </button>
    </form>
</div>
