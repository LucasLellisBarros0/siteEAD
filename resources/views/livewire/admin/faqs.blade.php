<div>
    <h1 class="admin-page-title">Perguntas Frequentes</h1>
    @include('admin.partials.flash')

    {{-- Categorias --}}
    <section class="admin-panel" style="margin-bottom:20px">
        <div class="admin-panel__header">
            <h2>Categorias</h2>
            <p style="margin:4px 0 0;font-size:.85rem;opacity:.6">Viram as abas da página de FAQ (as abas aparecem quando há mais de uma categoria com perguntas).</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px">
            @foreach ($categories as $cat)
                <span wire:key="faqcat-{{ $cat->id }}" style="display:inline-flex;align-items:center;gap:6px;padding:5px 6px 5px 12px;border-radius:999px;background:#eef2ff;font-size:.8rem;font-weight:700">
                    {{ $cat->name }} <small style="opacity:.55">({{ $counts[$cat->slug] ?? 0 }})</small>
                    <button type="button" wire:click="editCategory({{ $cat->id }})" class="admin-btn admin-btn--icon admin-btn--sm" title="Renomear"><i class="bi bi-pencil"></i></button>
                    @if ($cat->slug !== 'other')
                        <button type="button" wire:click="deleteCategory({{ $cat->id }})"
                                wire:confirm="Excluir a categoria '{{ $cat->name }}'? As {{ $counts[$cat->slug] ?? 0 }} pergunta(s) dela passam a aparecer em 'Outros'."
                                class="admin-btn admin-btn--icon admin-btn--sm admin-btn--danger" title="Excluir"><i class="bi bi-x-lg"></i></button>
                    @endif
                </span>
            @endforeach
        </div>
        <form wire:submit="saveCategory" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
            <div class="admin-field" style="margin:0">
                <label>{{ $editingCategoryId ? 'Renomear categoria' : 'Nova categoria' }}</label>
                <input type="text" wire:model="categoryName" placeholder="Ex: Diplomas">
                @error('categoryName') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">{{ $editingCategoryId ? 'Salvar' : 'Adicionar' }}</button>
            @if ($editingCategoryId)<button type="button" wire:click="resetCategory" class="admin-btn">Cancelar</button>@endif
        </form>
    </section>

    {{-- Pergunta (form) --}}
    <form wire:submit="save" class="admin-panel admin-form" style="margin-bottom:20px" id="faq-form">
        <div class="admin-panel__header"><h2>{{ $editingId ? 'Editar pergunta' : 'Nova pergunta' }}</h2></div>
        <div class="admin-field">
            <label>Pergunta</label>
            <input type="text" wire:model="faq.question">
            @error('faq.question') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label>Resposta <small style="opacity:.6">(quebras de linha são mantidas no site)</small></label>
            <textarea wire:model="faq.answer" rows="5"></textarea>
            @error('faq.answer') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end">
            <div class="admin-field">
                <label>Categoria</label>
                <select wire:model="faq.category">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin-field" style="width:110px">
                <label>Ordem</label>
                <input type="number" wire:model="faq.sort_order">
            </div>
            <div class="admin-field">
                <label><input type="checkbox" wire:model="faq.active"> Ativa (visível no site)</label>
            </div>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="admin-btn admin-btn--primary">{{ $editingId ? 'Salvar pergunta' : 'Adicionar pergunta' }}</button>
            @if ($editingId)<button type="button" wire:click="resetFaq" class="admin-btn">Cancelar</button>@endif
        </div>
    </form>

    {{-- Lista --}}
    <section class="admin-panel">
        <div class="admin-panel__header"><h2>Perguntas ({{ $faqs->count() }})</h2></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Categoria</th><th>Pergunta</th><th class="admin-table-order">Ordem</th><th>Status</th><th class="admin-table-actions">Ações</th></tr></thead>
                <tbody>
                    @forelse ($faqs as $f)
                        <tr wire:key="faq-{{ $f->id }}" @if (!$f->active) style="opacity:.55" @endif>
                            <td><small>{{ $names[$f->category] ?? 'Outros' }}</small></td>
                            <td>
                                <strong>{{ $f->question }}</strong><br>
                                <small style="opacity:.6">{{ \Illuminate\Support\Str::limit($f->answer, 110) }}</small>
                            </td>
                            <td class="admin-table-order">{{ $f->sort_order }}</td>
                            <td><span class="admin-badge {{ $f->active ? 'admin-badge--active' : 'admin-badge--inactive' }}">{{ $f->active ? 'Ativa' : 'Inativa' }}</span></td>
                            <td class="admin-table-actions">
                                <div class="admin-td-actions">
                                    <button type="button" wire:click="toggle({{ $f->id }})" class="admin-btn admin-btn--icon {{ $f->active ? 'admin-btn--warning' : 'admin-btn--success' }}" title="{{ $f->active ? 'Desativar' : 'Ativar' }}"><i class="bi {{ $f->active ? 'bi-eye-slash' : 'bi-eye' }}"></i></button>
                                    <button type="button" wire:click="edit({{ $f->id }})" onclick="document.getElementById('faq-form').scrollIntoView({behavior:'smooth'})" class="admin-btn admin-btn--icon admin-btn--primary" title="Editar"><i class="bi bi-pencil-square"></i></button>
                                    <button type="button" wire:click="delete({{ $f->id }})" wire:confirm="Excluir esta pergunta?" class="admin-btn admin-btn--icon admin-btn--danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Nenhuma pergunta cadastrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
