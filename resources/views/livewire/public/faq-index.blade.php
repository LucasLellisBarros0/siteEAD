<div>
    <div class="faq-hero">
        <div class="container">
            <h1 class="faq-hero__title">Dúvidas Frequentes</h1>
            <p class="faq-hero__sub">Encontre respostas rápidas para as perguntas mais comuns</p>
            <div class="faq-search-wrap">
                <i class="bi bi-search faq-search-icon" aria-hidden="true"></i>
                <input type="search" id="faq-search" class="faq-search" placeholder="Buscar pergunta..." autocomplete="off">
            </div>
        </div>
    </div>

    <section class="section" style="padding-top:52px;padding-bottom:72px">
        <div class="container" style="max-width:780px">
            @if ($categories->count() > 1)
                <div class="faq-cats" id="faq-cats">
                    <button type="button" class="faq-cat-btn is-active" data-cat="">Todas as categorias</button>
                    @foreach ($categories as $key => $label)
                        <button type="button" class="faq-cat-btn" data-cat="{{ $key }}">{{ $label }}</button>
                    @endforeach
                </div>
            @endif

            <div id="faq-list">
                @if (!$hasFaqs)
                    <div class="faq-none">
                        <i class="bi bi-question-circle" style="font-size:2.4rem;display:block;margin-bottom:12px"></i>
                        Nenhuma pergunta cadastrada no momento.
                    </div>
                @endif

                @foreach ($categories as $catKey => $catLabel)
                    <div class="faq-group" data-cat="{{ $catKey }}">
                        <h2 class="faq-group-title">{{ $catLabel }}</h2>
                        @foreach ($grouped[$catKey] as $faq)
                            <details class="faq-item">
                                <summary class="faq-item__q">
                                    <span>{{ $faq->question }}</span>
                                    <i class="bi bi-chevron-down faq-item__chevron" aria-hidden="true"></i>
                                </summary>
                                <div class="faq-item__a">{!! nl2br(e($faq->answer)) !!}</div>
                            </details>
                        @endforeach
                    </div>
                @endforeach

                <div class="faq-none" id="faq-noresult" style="display:none">
                    <i class="bi bi-search" style="font-size:2rem;display:block;margin-bottom:10px"></i>
                    Nenhuma pergunta encontrada para sua busca.
                </div>
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
(function () {
    var catBtns = document.querySelectorAll('.faq-cat-btn');
    var groups = document.querySelectorAll('.faq-group');
    var searchInput = document.getElementById('faq-search');
    var items = document.querySelectorAll('.faq-item');
    var noResult = document.getElementById('faq-noresult');

    // Category tabs
    catBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            catBtns.forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            var cat = btn.getAttribute('data-cat');
            groups.forEach(function (g) { g.style.display = (!cat || g.getAttribute('data-cat') === cat) ? '' : 'none'; });
            items.forEach(function (i) { i.style.display = ''; });
            searchInput.value = '';
            noResult.style.display = 'none';
        });
    });

    // Instant search (resets the category tab; hides empty groups)
    searchInput.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        catBtns.forEach(function (b) { b.classList.remove('is-active'); });
        if (catBtns[0]) catBtns[0].classList.add('is-active');
        var anyVisible = false;
        items.forEach(function (item) {
            var show = !q || item.textContent.toLowerCase().includes(q);
            item.style.display = show ? '' : 'none';
            if (show) anyVisible = true;
        });
        groups.forEach(function (g) {
            var visible = Array.from(g.querySelectorAll('.faq-item')).some(function (i) { return i.style.display !== 'none'; });
            g.style.display = visible ? '' : 'none';
        });
        noResult.style.display = (!anyVisible && q) ? '' : 'none';
    });
})();
</script>
@endpush
