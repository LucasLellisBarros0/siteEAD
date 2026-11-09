<div>
    <h1 class="admin-page-title">Calendário Acadêmico</h1>
    @include('admin.partials.flash')
    @php
        $catMap = $categories->keyBy('slug');
        $other = $catMap->get('other');
        $catOf = fn ($slug) => $catMap->get($slug) ?? $other;
    @endphp

    {{-- PDF --}}
    <section class="admin-panel" style="margin-bottom:20px">
        <div class="admin-panel__header">
            <h2>Calendário em PDF</h2>
            <p style="margin:4px 0 0;font-size:.85rem;opacity:.6">O PDF fica disponível para download na página do calendário, junto com o calendário dinâmico. Sem PDF, o botão da página imprime o calendário.</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <span class="admin-btn admin-btn--icon" style="pointer-events:none;background:#f3f4f6">
                <i class="bi {{ $pdfUrl ? 'bi-file-earmark-pdf-fill' : 'bi-file-earmark-pdf' }}" style="color:{{ $pdfUrl ? '#dc2626' : '#bcc4d6' }}"></i>
            </span>
            @if ($pdfUrl)
                <a href="{{ $pdfUrl }}" target="_blank" rel="noopener" class="admin-btn admin-btn--icon admin-btn--secondary" title="Visualizar PDF"><i class="bi bi-eye"></i></a>
            @endif
            <label class="admin-btn admin-btn--icon admin-btn--primary" title="Enviar PDF" style="cursor:pointer">
                <i class="bi bi-upload"></i>
                <input type="file" wire:model="pdf" accept="application/pdf,.pdf" style="display:none">
            </label>
            @if ($pdfUrl)
                <button type="button" wire:click="removePdf" wire:confirm="Remover o PDF do calendário?" class="admin-btn admin-btn--icon admin-btn--danger" title="Remover PDF"><i class="bi bi-trash3-fill"></i></button>
            @else
                <span style="font-size:.82rem;opacity:.45;margin-left:4px">Nenhum PDF cadastrado.</span>
            @endif
            <span wire:loading wire:target="pdf"><small>Enviando…</small></span>
        </div>
        @error('pdf') <span class="admin-field-error">{{ $message }}</span> @enderror
    </section>

    {{-- Categorias --}}
    <section class="admin-panel" style="margin-bottom:20px">
        <div class="admin-panel__header"><h2>Categorias</h2></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Cor</th><th>Nome</th><th>Eventos</th><th class="admin-table-actions">Ações</th></tr></thead>
                <tbody>
                    @foreach ($categories as $cat)
                        <tr wire:key="cat-{{ $cat->id }}">
                            <td><span style="display:inline-block;width:18px;height:18px;border-radius:50%;background:{{ $cat->color_primary }}"></span></td>
                            <td>{{ $cat->name }} <small style="opacity:.45">({{ $cat->slug }})</small></td>
                            <td>{{ $eventCounts[$cat->slug] ?? 0 }}</td>
                            <td class="admin-table-actions">
                                <div class="admin-td-actions">
                                    <button type="button" wire:click="editCategory({{ $cat->id }})" class="admin-btn admin-btn--icon admin-btn--primary" title="Editar"><i class="bi bi-pencil-square"></i></button>
                                    @if ($cat->slug !== 'other')
                                        <button type="button" wire:click="deleteCategory({{ $cat->id }})"
                                                wire:confirm="Excluir a categoria '{{ $cat->name }}'? Os {{ $eventCounts[$cat->slug] ?? 0 }} evento(s) dela passam a aparecer como 'Outros'."
                                                class="admin-btn admin-btn--icon admin-btn--danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <form wire:submit="saveCategory" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-top:12px">
            <div class="admin-field" style="margin:0">
                <label>{{ $editingCategoryId ? 'Editar categoria' : 'Nova categoria' }}</label>
                <input type="text" wire:model="categoryName" placeholder="Ex: Semana acadêmica">
                @error('categoryName') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field" style="margin:0">
                <label>Cor</label>
                <input type="color" wire:model="categoryColor" style="width:48px;height:36px;padding:2px">
                @error('categoryColor') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">{{ $editingCategoryId ? 'Salvar' : 'Adicionar' }}</button>
            @if ($editingCategoryId)<button type="button" wire:click="resetCategory" class="admin-btn">Cancelar</button>@endif
        </form>
    </section>

    {{-- Evento (form) --}}
    <form wire:submit="saveEvent" class="admin-panel admin-form" style="margin-bottom:20px" id="event-form">
        <div class="admin-panel__header"><h2>{{ $editingEventId ? 'Editar evento' : 'Novo evento' }}</h2></div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
            <div class="admin-field" style="grid-column:1/-1">
                <label>Título</label>
                <input type="text" wire:model="event.title">
                @error('event.title') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Data inicial</label>
                <input type="date" wire:model="event.date_start">
                @error('event.date_start') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Data final <small style="opacity:.6">(opcional — para períodos)</small></label>
                <input type="date" wire:model="event.date_end">
                @error('event.date_end') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field">
                <label>Categoria</label>
                <select wire:model="event.category">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('event.category') <span class="admin-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="admin-field" style="display:flex;align-items:flex-end">
                <label><input type="checkbox" wire:model="event.active"> Ativo (visível no site)</label>
            </div>
            <div class="admin-field" style="grid-column:1/-1">
                <label>Descrição</label>
                <textarea wire:model="event.description" rows="3"></textarea>
            </div>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="admin-btn admin-btn--primary">{{ $editingEventId ? 'Salvar evento' : 'Adicionar evento' }}</button>
            @if ($editingEventId)<button type="button" wire:click="resetEvent" class="admin-btn">Cancelar</button>@endif
        </div>
    </form>

    {{-- Legenda + apagar todos --}}
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;align-items:center">
        @foreach ($categories as $cat)
            <span style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;background:{{ $cat->color_primary }}18;color:{{ $cat->color_primary }};font-size:.75rem;font-weight:700">
                <span style="width:8px;height:8px;border-radius:50%;background:{{ $cat->color_primary }};display:inline-block"></span>{{ $cat->name }}
            </span>
        @endforeach
        @if ($grouped->isNotEmpty())
            <div style="margin-left:auto;display:flex;gap:8px;align-items:center">
                @if (!$confirmingDeleteAll)
                    <button type="button" wire:click="armDeleteAll" wire:confirm="Tem certeza que deseja apagar TODOS os eventos do calendário? Essa ação não pode ser desfeita."
                            class="admin-btn admin-btn--sm admin-btn--danger"><i class="bi bi-trash3"></i> Apagar todos os eventos</button>
                @else
                    <span style="font-size:.82rem;color:#b91c1c;font-weight:700">Confirme a exclusão em massa:</span>
                    <button type="button" wire:click="deleteAllEvents" wire:confirm="Confirmar exclusão em massa de todos os eventos?"
                            class="admin-btn admin-btn--sm admin-btn--danger">Sim, apagar tudo</button>
                    <button type="button" wire:click="$set('confirmingDeleteAll', false)" class="admin-btn admin-btn--sm">Cancelar</button>
                @endif
            </div>
        @endif
    </div>

    {{-- Eventos por mês --}}
    @forelse ($grouped as $monthKey => $monthEvents)
        @php [$yr, $mo] = explode('-', $monthKey); @endphp
        <section class="admin-panel" wire:key="month-{{ $monthKey }}" style="margin-bottom:14px">
            <h3 style="margin:0 0 10px">{{ \App\Livewire\Admin\Calendar::PT_MONTHS[(int) $mo] }} {{ $yr }}</h3>
            <table class="admin-table">
                <tbody>
                    @foreach ($monthEvents as $ev)
                        @php $cat = $catOf($ev->category); $color = $cat?->color_primary ?? '#6b7280'; @endphp
                        <tr wire:key="ev-{{ $ev->id }}" @if (!$ev->active) style="opacity:.5" @endif>
                            <td style="width:70px;border-left:4px solid {{ $color }}"><strong style="color:{{ $color }}">{{ $ev->date_start->format('d/m') }}</strong></td>
                            <td>
                                {{ $ev->title }}
                                @if ($ev->date_end && !$ev->date_end->equalTo($ev->date_start))
                                    <small style="opacity:.6">— até {{ $ev->date_end->format('d/m/Y') }}</small>
                                @endif
                                @if ($ev->description)<br><small style="opacity:.6">{{ \Illuminate\Support\Str::limit($ev->description, 90) }}</small>@endif
                            </td>
                            <td><span style="padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:700;background:{{ $color }}22;color:{{ $color }}">{{ $cat?->name ?? 'Outros' }}</span></td>
                            <td><span class="admin-badge {{ $ev->active ? 'admin-badge--active' : 'admin-badge--inactive' }}">{{ $ev->active ? 'Ativo' : 'Inativo' }}</span></td>
                            <td class="admin-table-actions">
                                <div class="admin-td-actions">
                                    <button type="button" wire:click="toggleEvent({{ $ev->id }})" class="admin-btn admin-btn--icon {{ $ev->active ? 'admin-btn--warning' : 'admin-btn--success' }}" title="{{ $ev->active ? 'Desativar' : 'Ativar' }}"><i class="bi {{ $ev->active ? 'bi-eye-slash' : 'bi-eye' }}"></i></button>
                                    <button type="button" wire:click="editEvent({{ $ev->id }})" onclick="document.getElementById('event-form').scrollIntoView({behavior:'smooth'})" class="admin-btn admin-btn--icon admin-btn--primary" title="Editar"><i class="bi bi-pencil-square"></i></button>
                                    <button type="button" wire:click="deleteEvent({{ $ev->id }})" wire:confirm="Excluir o evento '{{ $ev->title }}'?" class="admin-btn admin-btn--icon admin-btn--danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <div class="admin-panel"><p style="opacity:.6;margin:0">Nenhum evento cadastrado.</p></div>
    @endforelse
</div>
