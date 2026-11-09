<div>
    <h1 class="admin-page-title">{{ $bannerId ? 'Editar Banner' : 'Novo Banner' }}</h1>
    @include('admin.partials.flash')

    <form wire:submit="save" id="banner-form">
        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2>Imagens do banner</h2>
                <p style="margin:4px 0 0;font-size:.88rem;opacity:.65">
                    Desktop exibido em telas &gt;768px · Mobile exibido em telas ≤768px (recomendado 1080×1350px).
                    Se não enviar a imagem mobile, o banner desktop será exibido em todos os dispositivos.
                </p>
            </div>

            <div style="display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:24px;align-items:start">
                {{-- Desktop --}}
                <div class="admin-field">
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
                        <i class="bi bi-display" style="color:#4f46e5"></i> Desktop <small style="font-weight:400;opacity:.6">(recomendado 1920×600px) — obrigatória</small>
                    </label>
                    <label class="admin-img-upload__preview" style="width:100%;height:360px;border-radius:14px;overflow:hidden;cursor:pointer" title="Clique para selecionar imagem">
                        @if ($desktop && !$errors->has('desktop'))
                            <img src="{{ $desktop->temporaryUrl() }}" alt="preview" style="width:100%;height:100%;object-fit:cover;display:block">
                        @elseif ($currentImage)
                            <img src="{{ $currentImage }}" alt="preview" style="width:100%;height:100%;object-fit:cover;display:block">
                        @else
                            <i class="bi bi-image" style="font-size:3rem;opacity:.3"></i>
                        @endif
                        <input type="file" wire:model="desktop" accept="image/*">
                    </label>
                    <div wire:loading wire:target="desktop"><small>Enviando…</small></div>
                    @if ($currentImage && !$desktop)
                        <small style="display:block;margin-top:6px;opacity:.6"><i class="bi bi-check-circle-fill" style="color:#16a34a"></i> Imagem atual. Clique no preview para substituir.</small>
                    @endif
                    @error('desktop') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Mobile --}}
                <div class="admin-field">
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
                        <i class="bi bi-phone" style="color:#0891b2"></i> Mobile <small style="font-weight:400;opacity:.6">(1080×1350px) — opcional</small>
                    </label>
                    <label class="admin-img-upload__preview" style="width:100%;height:360px;border-radius:14px;overflow:hidden;cursor:pointer" title="Clique para selecionar imagem mobile">
                        @if ($mobile && !$errors->has('mobile'))
                            <img src="{{ $mobile->temporaryUrl() }}" alt="preview mobile" style="width:100%;height:100%;object-fit:cover;display:block">
                        @elseif ($currentMobile && !$removeMobile)
                            <img src="{{ $currentMobile }}" alt="preview mobile" style="width:100%;height:100%;object-fit:cover;display:block">
                        @else
                            <span style="display:flex;flex-direction:column;align-items:center">
                                <i class="bi bi-phone" style="font-size:2.4rem;opacity:.2"></i>
                                <small style="font-size:.72rem;opacity:.4;margin-top:4px">opcional</small>
                            </span>
                        @endif
                        <input type="file" wire:model="mobile" accept="image/*">
                    </label>
                    <div wire:loading wire:target="mobile"><small>Enviando…</small></div>
                    @if ($currentMobile && !$mobile)
                        <label style="display:block;margin-top:6px;font-size:.8rem">
                            <input type="checkbox" wire:model.live="removeMobile"> Remover arte mobile (usar a desktop no celular)
                        </label>
                    @endif
                    @error('mobile') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div style="display:flex;gap:16px;margin-top:20px;flex-wrap:wrap">
                <div class="admin-infield" style="width:120px">
                    <label>Ordem</label>
                    <input type="number" wire:model="form.order">
                </div>
                <div class="admin-infield" style="width:180px">
                    <label>Status</label>
                    <select wire:model="form.active">
                        <option value="1">Ativo</option>
                        <option value="0">Inativo</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2>Botões <small style="font-weight:400;font-size:.85rem;opacity:.65">— só aparecem se texto E link estiverem preenchidos</small></h2>
            </div>
            <div class="admin-form-grid admin-form-grid--4">
                <div class="admin-field"><label>Texto botão 1</label><input type="text" wire:model="form.cta_label" placeholder="Ex: Inscrições abertas"></div>
                <div class="admin-field"><label>Link botão 1</label><input type="text" wire:model="form.cta_url" placeholder="https://..."></div>
                <div class="admin-field"><label>Texto botão 2</label><input type="text" wire:model="form.secondary_cta_label" placeholder="Ex: Saiba mais"></div>
                <div class="admin-field"><label>Link botão 2</label><input type="text" wire:model="form.secondary_cta_url" placeholder="https://..."></div>
            </div>
        </section>

        <div class="admin-actions-row">
            <a class="admin-btn admin-btn--secondary" href="{{ route('admin.banners.index') }}">Cancelar</a>
        </div>

        <button type="submit" class="fab-save" title="Salvar" wire:loading.attr="disabled">
            <i class="bi bi-floppy2-fill"></i>
            <span class="fab-save__text">{{ $bannerId ? 'Salvar alterações' : 'Criar banner' }}</span>
        </button>
    </form>
</div>
