<div>
    <h1 class="admin-page-title">Páginas</h1>
    @include('admin.partials.flash')

    <section class="admin-panel">
        <div class="admin-panel__header">
            <h2>Páginas web ({{ count($pages) }})</h2>
            @unless ($showForm)
                <x-admin.fab-add label="Adicionar página" inline wire:click="create" />
            @endunless
        </div>
        @if ($pages === [])
            <p style="opacity:.6">Nenhuma página cadastrada ainda.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Título</th><th>URL</th><th>Navbar / Footer</th><th class="admin-table-actions">Ações</th></tr></thead>
                    <tbody>
                        @foreach ($pages as $pageSlug => $page)
                            <tr wire:key="page-{{ $pageSlug }}" @if ($editing === $pageSlug) style="background:#eef2ff" @endif>
                                <td>
                                    @if (!empty($page['bg_color']) && $page['bg_color'] !== '#ffffff')
                                        <span title="Cor de fundo" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $page['bg_color'] }};border:1px solid #ccc;margin-right:6px"></span>
                                    @endif
                                    {{ $page['title'] ?? $pageSlug }}
                                </td>
                                <td><code>/page/{{ $pageSlug }}</code></td>
                                <td><small>{{ ($page['show_nav'] ?? true) ? 'Navbar' : '—' }} / {{ ($page['show_footer'] ?? true) ? 'Footer' : '—' }}</small></td>
                                <td class="admin-table-actions">
                                    <x-admin.row-actions
                                        edit-click="edit('{{ $pageSlug }}')"
                                        delete-click="delete('{{ $pageSlug }}')"
                                        delete-confirm="Excluir a página '{{ $page['title'] ?? $pageSlug }}'? Links para /page/{{ $pageSlug }} deixarão de funcionar."
                                        scroll-to="page-form"
                                    >
                                        <x-slot:before>
                                            <a class="admin-btn admin-btn--icon admin-btn--secondary" href="{{ route('page.show', $pageSlug) }}" target="_blank" rel="noopener" title="Ver página"><i class="bi bi-eye-fill"></i></a>
                                        </x-slot:before>
                                    </x-admin.row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($showForm)
    <section class="admin-panel">
        <div class="admin-panel__header">
            <h2>{!! $editing ? 'Editando: <em>' . e($form['title'] ?: $editing) . '</em>' : 'Nova Página Web' !!}</h2>
            <button type="button" wire:click="closeForm" class="admin-btn admin-btn--secondary">Fechar</button>
        </div>

        <form wire:submit="save" id="page-form">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px">
                <div class="admin-field">
                    <label>Título da página</label>
                    <input type="text" wire:model.live.debounce.400ms="form.title" placeholder="Ex: Sobre o UNIVAG">
                    @error('form.title') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Slug (URL) <small style="font-weight:400;opacity:.6">somente letras, números e -</small></label>
                    <input type="text" wire:model.blur="slug" placeholder="sobre-o-univag">
                    <small style="opacity:.55">URL pública: <code>/page/{{ $slug ?: '…' }}</code>
                        @if ($editing === null) — gerado a partir do título @endif</small>
                    @error('slug') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field">
                    <label>Cor de fundo</label>
                    <div style="display:flex;gap:10px;align-items:center">
                        <input type="color" wire:model.live="form.bg_color" style="width:48px;height:36px;padding:2px;border-radius:8px;cursor:pointer">
                        <input type="text" wire:model.blur="form.bg_color" style="width:100px" placeholder="#ffffff">
                    </div>
                    @error('form.bg_color') <span class="admin-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="admin-field" style="display:flex;align-items:flex-end;gap:24px;padding-bottom:6px">
                    <label><input type="checkbox" wire:model="form.show_nav"> Mostrar navbar</label>
                    <label><input type="checkbox" wire:model="form.show_footer"> Mostrar footer</label>
                </div>
            </div>

            <div class="admin-field" style="margin-top:16px">
                <label>Conteúdo da página</label>
                <div wire:key="page-editor-{{ $editorKey }}">
                    <x-admin.rich-editor model="form.content_html" :value="$form['content_html']" />
                </div>
            </div>

            @if ($editing)
                <div style="display:flex;gap:12px;align-items:center;margin-top:16px">
                    <a href="{{ route('page.show', $editing) }}" target="_blank" rel="noopener" class="admin-btn admin-btn--secondary"><i class="bi bi-eye-fill"></i> Ver Página</a>
                    <span style="font-size:.82rem;opacity:.55;margin-left:auto">URL: <code>/page/{{ $editing }}</code></span>
                </div>
            @endif

            <x-admin.fab-save label="Salvar Página" />
        </form>
    </section>
    @endif
</div>
