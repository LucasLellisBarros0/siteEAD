{{--
    Paginação sem dependência do Tailwind (a view padrão do Laravel,
    "pagination::tailwind", usa classes utilitárias como w-5/h-5 que não
    existem no admin — o admin reaproveita o admin.css legado, não Tailwind.
    Sem essas classes o <svg> das setas renderiza no tamanho nativo, enorme.
    Esta view usa só texto e as classes admin-btn já existentes.

    Os controles são botões com wire:click, não <a href>: numa re-renderização
    do Livewire o paginator usa o path relativo da requisição original
    ("admin/zoom/meetings", sem "/" inicial), e os links viravam
    /admin/zoom/admin/zoom/meetings?page=N (404).
--}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="admin-pagination">
        @if ($paginator->onFirstPage())
            <span class="admin-btn admin-btn--sm" aria-disabled="true">&laquo; Anterior</span>
        @else
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" rel="prev" class="admin-btn admin-btn--sm">&laquo; Anterior</button>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="admin-pagination__dots">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="admin-btn admin-btn--sm admin-btn--primary" aria-current="page">{{ $page }}</span>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" wire:key="page-{{ $page }}" class="admin-btn admin-btn--sm">{{ $page }}</button>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" rel="next" class="admin-btn admin-btn--sm">Próxima &raquo;</button>
        @else
            <span class="admin-btn admin-btn--sm" aria-disabled="true">Próxima &raquo;</span>
        @endif
    </nav>
@endif
