<div>
    <h1 class="admin-page-title">Gerenciar Banners</h1>
    @include('admin.partials.flash')

    <div class="admin-grid-cards">
        @foreach ($stats as $label => $value)
            <section class="admin-stat-card"><h2>{{ $label }}</h2><strong>{{ $value }}</strong></section>
        @endforeach
    </div>

    <section class="admin-panel">
        <div class="admin-panel__header">
            <h2>Lista de banners</h2>
            <a class="admin-btn admin-btn--success" href="{{ route('admin.banners.create') }}">Adicionar banner</a>
        </div>
        <p style="margin:0 0 12px;font-size:.85rem;opacity:.7">
            Cada banner tem duas artes: <strong>desktop</strong> (telas &gt; 768px, 1920×600px) e <strong>mobile</strong>
            (telas ≤ 768px, 1080×1350px). Sem a arte mobile, a desktop é exibida em todos os dispositivos.
            Banners inativos continuam aqui, mas não aparecem no site.
        </p>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Imagem</th>
                        <th>Botões</th>
                        <th>Status</th>
                        <th class="admin-table-order">Ordem</th>
                        <th class="admin-table-actions">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($slides as $slide)
                        @php
                            $desktopUrl = \App\Domain\Cms\Services\HeroBannerService::url($slide['image']);
                            $mobileUrl = \App\Domain\Cms\Services\HeroBannerService::url($slide['image_mobile']);
                        @endphp
                        <tr wire:key="banner-{{ $slide['id'] }}" @if (!$slide['active']) style="opacity:.6" @endif>
                            <td>
                                <div style="display:flex;gap:12px;align-items:flex-end">
                                    <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex-shrink:0">
                                        @if ($desktopUrl)
                                            <a href="{{ $desktopUrl }}" target="_blank" rel="noopener" title="Abrir arte desktop">
                                                <img src="{{ $desktopUrl }}" alt="banner desktop" style="display:block;width:120px;height:72px;object-fit:cover;border-radius:8px">
                                            </a>
                                        @else
                                            <div style="width:120px;height:72px;border:1.5px dashed #fca5a5;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.7rem;color:#b91c1c">sem imagem</div>
                                        @endif
                                        <span style="font-size:.65rem;color:#6b7280">Desktop</span>
                                    </div>
                                    <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex-shrink:0">
                                        @if ($mobileUrl)
                                            <a href="{{ $mobileUrl }}" target="_blank" rel="noopener" title="Abrir arte mobile">
                                                <img src="{{ $mobileUrl }}" alt="banner mobile" style="display:block;width:54px;height:72px;object-fit:cover;border-radius:8px">
                                            </a>
                                            <span style="font-size:.65rem;color:#6b7280">Mobile</span>
                                        @else
                                            <div style="width:54px;height:72px;border:1.5px dashed #d1d5db;border-radius:8px;display:flex;align-items:center;justify-content:center;opacity:.5;font-size:1.1rem" title="Sem arte mobile — usa a desktop"><i class="bi bi-phone"></i></div>
                                            <span style="font-size:.65rem;color:#9ca3af">Mobile</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <small>
                                    {{ $slide['cta_label'] ?: '—' }}
                                    @if ($slide['secondary_cta_label']) / {{ $slide['secondary_cta_label'] }} @endif
                                </small>
                            </td>
                            <td>
                                <span class="admin-badge {{ $slide['active'] ? 'admin-badge--active' : 'admin-badge--inactive' }}">
                                    {{ $slide['active'] ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td class="admin-table-order">
                                <input class="admin-input-order" type="number" value="{{ $slide['order'] }}"
                                       wire:change="setOrder('{{ $slide['id'] }}', $event.target.value)">
                            </td>
                            <td class="admin-table-actions">
                                <div class="admin-td-actions">
                                    <button type="button" wire:click="toggle('{{ $slide['id'] }}')"
                                            class="admin-btn admin-btn--icon {{ $slide['active'] ? 'admin-btn--warning' : 'admin-btn--success' }}"
                                            title="{{ $slide['active'] ? 'Desativar' : 'Ativar' }}"><i class="bi {{ $slide['active'] ? 'bi-eye-slash' : 'bi-eye' }}"></i></button>
                                    <a class="admin-btn admin-btn--icon admin-btn--primary" href="{{ route('admin.banners.edit', $slide['id']) }}" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                    <button type="button" wire:click="delete('{{ $slide['id'] }}')" wire:confirm="Deseja excluir este banner?"
                                            class="admin-btn admin-btn--icon admin-btn--danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Nenhum banner cadastrado. <a href="{{ route('admin.banners.create') }}">Adicionar o primeiro</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
