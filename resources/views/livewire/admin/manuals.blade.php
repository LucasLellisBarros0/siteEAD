<div>
    <h1 class="admin-page-title">Manuais</h1>
    @include('admin.partials.flash')

    {{-- ── Página ─────────────────────────────────────────────────────── --}}
    <form wire:submit="savePageConfig" class="admin-card admin-form">
        <h2>Página de manuais</h2>
        <div class="admin-field">
            <label>Título da página</label>
            <input type="text" wire:model="pageTitle">
            @error('pageTitle') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label>Introdução</label>
            <textarea wire:model="pageIntro" rows="3"></textarea>
        </div>
        <div class="admin-field">
            <label>Banner</label>
            @if ($bannerUrl)
                <img src="{{ $bannerUrl }}" alt="Banner atual" style="max-width:320px;display:block;margin-bottom:.5rem">
            @endif
            <input type="file" wire:model="banner" accept="image/*">
            @error('banner') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <x-admin.fab-save label="Salvar página" inline />
    </form>

    {{-- ── Categoria ──────────────────────────────────────────────────── --}}
    <form wire:submit="saveCategory" class="admin-card admin-form">
        <h2>{{ $editingCategory ? 'Editar categoria' : 'Nova categoria' }}</h2>
        <div class="admin-form-grid">
            <div class="admin-field">
                <label>Chave (ex.: aluno, professor)</label>
                <input type="text" wire:model="category.category_key" @disabled($editingCategory)>
                @error('category.category_key') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Ordem</label>
                <input type="number" wire:model="category.sort_order">
            </div>
        </div>
        <div class="admin-form-grid">
            <div class="admin-field">
                <label>Título (aba)</label>
                <input type="text" wire:model="category.title">
                @error('category.title') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Título da seção de manuais</label>
                <input type="text" wire:model="category.manuals_title">
            </div>
        </div>
        <div class="admin-field">
            <label>Título da seção de vídeos</label>
            <input type="text" wire:model="category.videos_title">
        </div>
        <div class="admin-form-actions">
            @if ($editingCategory)
                <button type="button" wire:click="resetCategory" class="admin-btn">Cancelar</button>
            @endif
        </div>
        <x-admin.fab-save label="Salvar categoria" inline />
    </form>

    {{-- ── Manual (form) ──────────────────────────────────────────────── --}}
    @if ($manual['category'])
        <form wire:submit="saveManual" class="admin-card admin-form" id="manual-form">
            <h2>{{ $editingManualId ? 'Editar manual' : 'Novo manual' }}
                <small>— {{ $categories->firstWhere('category_key', $manual['category'])?->title }}</small></h2>

            <div class="admin-form-grid">
                @if ($editingManualId)
                    <div class="admin-field">
                        <label>Categoria</label>
                        <select wire:model="manual.category">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->category_key }}">{{ $cat->title }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="admin-field">
                    <label>Tipo</label>
                    <select wire:model.live="manual.media_type">
                        <option value="pdf">PDF</option>
                        <option value="video">Vídeo</option>
                    </select>
                </div>
            </div>
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label>Título</label>
                    <input type="text" wire:model="manual.title">
                    @error('manual.title') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Ordem</label>
                    <input type="number" wire:model="manual.sort_order">
                </div>
            </div>
            <div class="admin-field">
                <label>Descrição</label>
                <textarea wire:model="manual.description" rows="3"></textarea>
            </div>
            @if ($manual['media_type'] === 'pdf')
                <div class="admin-form-grid">
                    <div class="admin-field">
                        <label>Arquivo PDF (até 50 MB)</label>
                        <input type="file" wire:model="manualPdf" accept="application/pdf">
                        <div wire:loading wire:target="manualPdf"><small>Enviando…</small></div>
                        @error('manualPdf') <span class="admin-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="admin-field">
                        <label>…ou link externo para o PDF</label>
                        <input type="text" wire:model="manual.pdf_url" placeholder="https://">
                        @error('manual.pdf_url') <span class="admin-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            @else
                <div class="admin-field">
                    <label>URL do vídeo</label>
                    <input type="text" wire:model="manual.video_url" placeholder="https://">
                    @error('manual.video_url') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
            <div class="admin-field">
                <label>Imagem de capa</label>
                <input type="file" wire:model="manualImage" accept="image/*">
                @error('manualImage') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-form-actions">
                <button type="button" wire:click="resetManual" class="admin-btn">Cancelar</button>
            </div>
            <x-admin.fab-save label="Salvar manual" inline />
        </form>
    @endif

    {{-- ── Vídeo (form) ───────────────────────────────────────────────── --}}
    @if ($video['category'])
        <form wire:submit="saveVideo" class="admin-card admin-form">
            <h2>{{ $editingVideoId ? 'Editar vídeo' : 'Novo vídeo' }}
                <small>— {{ $categories->firstWhere('category_key', $video['category'])?->title }}</small></h2>
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label>Título</label>
                    <input type="text" wire:model="video.title">
                    @error('video.title') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Ordem</label>
                    <input type="number" wire:model="video.sort_order">
                </div>
            </div>
            <div class="admin-field">
                <label>URL do vídeo (Vimeo/YouTube)</label>
                <input type="text" wire:model="video.video_url">
                @error('video.video_url') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-form-actions">
                <button type="button" wire:click="resetVideo" class="admin-btn">Cancelar</button>
            </div>
            <x-admin.fab-save label="Salvar vídeo" inline />
        </form>
    @endif

    {{-- ── Listagem por categoria ─────────────────────────────────────── --}}
    @forelse ($categories as $cat)
        <section class="admin-card" wire:key="cat-{{ $cat->category_key }}">
            <h2>{{ $cat->title }} <small>({{ $cat->category_key }})</small></h2>
            <div class="admin-form-actions" style="align-items:center">
                <x-admin.fab-add label="Adicionar manual" inline wire:click="newManual('{{ $cat->category_key }}')" />
                <x-admin.fab-add label="Adicionar vídeo" inline wire:click="newVideo('{{ $cat->category_key }}')" />
                <button wire:click="editCategory('{{ $cat->category_key }}')" class="admin-btn admin-btn--sm">Editar categoria</button>
                <button wire:click="deleteCategory('{{ $cat->category_key }}')"
                        wire:confirm="Excluir a categoria '{{ $cat->title }}' e TODOS os seus manuais e vídeos?"
                        class="admin-btn admin-btn--sm admin-btn--danger">Excluir categoria</button>
            </div>

            <h3>{{ $cat->manuals_title ?: 'Manuais' }}</h3>
            <table class="admin-table">
                <thead><tr><th>Ordem</th><th>Título</th><th>Tipo</th><th>Arquivo / link</th><th></th></tr></thead>
                <tbody>
                    @forelse ($cat->manuals as $m)
                        <tr wire:key="manual-{{ $m->id }}">
                            <td>{{ $m->sort_order }}</td>
                            <td>{{ $m->title }}</td>
                            <td>{{ strtoupper($m->media_type) }}</td>
                            <td>
                                @if ($m->media_type === 'pdf' && $m->pdf_path)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($m->pdf_path) }}" target="_blank">{{ $m->pdf_filename ?: 'PDF' }}</a>
                                    <button wire:click="removeManualPdf({{ $m->id }})" wire:confirm="Remover o PDF deste manual?" class="admin-btn admin-btn--sm">remover</button>
                                @elseif ($m->media_type === 'pdf' && $m->pdf_url)
                                    <a href="{{ $m->pdf_url }}" target="_blank">link externo</a>
                                @elseif ($m->video_url)
                                    <a href="{{ $m->video_url }}" target="_blank">vídeo</a>
                                @else
                                    <em>—</em>
                                @endif
                            </td>
                            <td>
                                <x-admin.row-actions
                                    edit-click="editManual({{ $m->id }})"
                                    delete-click="deleteManual({{ $m->id }})"
                                    delete-confirm="Remover este manual?"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Nenhum manual nesta categoria.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h3>{{ $cat->videos_title ?: 'Vídeos' }}</h3>
            <table class="admin-table">
                <thead><tr><th>Ordem</th><th>Título</th><th>URL</th><th></th></tr></thead>
                <tbody>
                    @forelse ($cat->videos as $v)
                        <tr wire:key="video-{{ $v->id }}">
                            <td>{{ $v->sort_order }}</td>
                            <td>{{ $v->title }}</td>
                            <td>@if ($v->video_url)<a href="{{ $v->video_url }}" target="_blank">{{ \Illuminate\Support\Str::limit($v->video_url, 50) }}</a>@endif</td>
                            <td>
                                <x-admin.row-actions
                                    edit-click="editVideo({{ $v->id }})"
                                    delete-click="deleteVideo({{ $v->id }})"
                                    delete-confirm="Remover este vídeo?"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Nenhum vídeo nesta categoria.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @empty
        <div class="admin-card"><p>Nenhuma categoria cadastrada ainda. Crie uma acima (ex.: <code>aluno</code>, <code>professor</code>).</p></div>
    @endforelse
</div>
