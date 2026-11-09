@php
    $siteName = app(\App\Domain\Cms\Repositories\SiteContentRepositoryInterface::class)->get('site.site_name', 'UNIVAG EAD');
@endphp
<div>
    <style>
    /* Tela: logo de print oculto */
    .cal-print-logo { display:none; }
    @media print {
        * { -webkit-print-color-adjust:exact !important; print-color-adjust:exact !important; }
        .topbar, .header, .nav, .cal-spotlight-section, .cal-toolbar, .cal-sidebar, footer, .wa-float,
        .cal-event__gcal, #cookie-banner { display:none !important; }
        body { background:#fff !important; color:#111 !important; margin:0; padding:0 !important; }
        main { padding:0 !important; }
        .cal-layout { flex-direction:column !important; }
        #cal-main { width:100% !important; padding-top:20px !important; }
        @page { margin:14mm 0 18mm; }
        .calendar-hero { background:#0d0f5e !important; padding:32px 40px 28px !important; margin:0 !important; text-align:center; }
        .calendar-hero__title, .calendar-hero__sub { display:none !important; }
        .cal-print-logo { display:flex !important; flex-direction:column; align-items:center; gap:0; }
        .cal-print-logo img { height:52px; width:auto; margin-bottom:20px; }
        .cal-print-logo__text { color:#fff; font-weight:900; font-size:20px; }
        .cal-print-logo__year { color:rgba(255,255,255,.95); font-size:20px; font-weight:800; letter-spacing:.22em; text-transform:uppercase;
            border-top:1px solid rgba(255,255,255,.25); margin-top:20px; padding-top:16px; width:100%; text-align:center; }
        .section { padding:0 !important; }
        .container { padding:0 40px !important; max-width:100% !important; }
        .cal-month-label { background:#0d0f5e !important; color:#fff !important; padding:5px 12px !important; border-radius:6px !important; font-size:11px !important; margin:0 0 8px !important; }
        .cal-month-group { background:transparent !important; border-radius:0 !important; box-shadow:none !important; margin-bottom:16px !important; break-inside:avoid; page-break-inside:avoid; }
        .cal-event { padding:8px 10px !important; border-left-width:3px !important; break-inside:avoid; page-break-inside:avoid; box-shadow:none !important; }
        .cal-event__title { font-size:13px !important; }
        .cal-event__day { font-size:20px !important; }
        .cal-event__mon, .cal-event__cat { font-size:10px !important; }
        .cal-event__cat { padding:2px 7px !important; }
        .cal-event__desc { font-size:11px !important; }
    }
    </style>

    <div class="calendar-hero">
        <div class="container">
            {{-- Logo + ano: visível só na impressão, dentro do hero escuro --}}
            <div class="cal-print-logo">
                @if ($printLogo)
                    <img src="{{ $printLogo }}" alt="{{ $siteName }}">
                @else
                    <span class="cal-print-logo__text">{{ $siteName }}</span>
                @endif
                <span class="cal-print-logo__year">Calendário Acadêmico {{ now()->year }}</span>
            </div>
            <h1 class="calendar-hero__title">Calendário Acadêmico</h1>
            <p class="calendar-hero__sub">Acompanhe as datas importantes do seu semestre</p>
        </div>
    </div>

    @if ($spotlight->isNotEmpty())
        <section class="cal-spotlight-section">
            <div class="container">
                <div class="cal-spot">
                    <p class="cal-spot__label"><i class="bi bi-calendar-event-fill"></i> Calendário Acadêmico EAD — evento em destaque</p>
                    <button class="cal-spot__arrow" id="calPrev" aria-label="Evento anterior">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
                    </button>
                    <div class="cal-spot__track" id="calTrack" wire:ignore></div>
                    <button class="cal-spot__arrow" id="calNext" aria-label="Próximo evento">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <p class="cal-spot__counter" id="calCounter"></p>
                </div>
            </div>
        </section>
    @endif

    <section class="section" style="padding-top:48px;padding-bottom:72px">
        <div class="container">
            <div class="cal-toolbar">
                <div class="cal-filter" id="cal-filter">
                    <button type="button" class="cal-filter-btn is-active" data-cat="">Todos</button>
                    @foreach ($categories as $key => $cat)
                        <button type="button" class="cal-filter-btn" data-cat="{{ $key }}">
                            <span class="cal-dot" style="background:{{ $cat['color'] }}"></span>{{ $cat['label'] }}
                        </button>
                    @endforeach
                </div>
                @if ($pdfUrl)
                    <a class="cal-pdf-btn" href="{{ $pdfUrl }}" target="_blank" rel="noopener" download>
                        <i class="bi bi-file-earmark-pdf-fill" style="color:#dc2626"></i> Baixar Calendário PDF
                    </a>
                @else
                    <button type="button" class="cal-pdf-btn" onclick="window.print()">
                        <i class="bi bi-file-earmark-pdf-fill" style="color:#dc2626"></i> Baixar Calendário PDF
                    </button>
                @endif
            </div>

            <div style="display:flex;gap:32px;align-items:flex-start" class="cal-layout">
                <div style="flex:1;min-width:0" id="cal-main">
                    @if ($grouped->isEmpty())
                        <div class="cal-empty">
                            <i class="bi bi-calendar3" style="font-size:2.4rem;display:block;margin-bottom:12px"></i>
                            Nenhum evento cadastrado no momento.
                        </div>
                    @endif

                    @foreach ($grouped as $monthKey => $monthEvents)
                        @php [$yr, $mo] = explode('-', $monthKey); @endphp
                        <div class="cal-month-group" data-month="{{ $monthKey }}">
                            <h2 class="cal-month-label">{{ \App\Livewire\Public\CalendarIndex::PT_MONTHS[(int) $mo] }} {{ $yr }}</h2>
                            @foreach ($monthEvents as $ev)
                                @php $cat = $catOf($ev->category); @endphp
                                <div class="cal-event" data-cat="{{ $ev->category }}" style="border-left-color:{{ $cat['color'] }}">
                                    <div class="cal-event__date" style="color:{{ $cat['color'] }}">
                                        <span class="cal-event__day">{{ $ev->date_start->format('d') }}</span>
                                        <span class="cal-event__mon">{{ \App\Livewire\Public\CalendarIndex::PT_SHORT[(int) $ev->date_start->format('m')] }}</span>
                                    </div>
                                    <div class="cal-event__body">
                                        <h3 class="cal-event__title">{{ $ev->title }}</h3>
                                        <div class="cal-event__meta">
                                            <span class="cal-event__cat" style="background:{{ $cat['color'] }}22;color:{{ $cat['color'] }}">{{ $cat['label'] }}</span>
                                            @if ($ev->date_end && !$ev->date_end->equalTo($ev->date_start))
                                                <span class="cal-event__range">até {{ $ev->date_end->format('d/m/Y') }}</span>
                                            @endif
                                        </div>
                                        @if ($ev->description)
                                            <p class="cal-event__desc">{{ $ev->description }}</p>
                                        @endif
                                    </div>
                                    <a class="cal-event__gcal" href="{{ \App\Livewire\Public\CalendarIndex::googleCalendarUrl($ev) }}" target="_blank" rel="noopener" title="Adicionar ao Google Agenda">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <rect x="3" y="4" width="18" height="18" rx="2" stroke="#1a73e8" stroke-width="2"/>
                                            <line x1="3" y1="9" x2="21" y2="9" stroke="#1a73e8" stroke-width="2"/>
                                            <line x1="8" y1="2" x2="8" y2="6" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                            <line x1="16" y1="2" x2="16" y2="6" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                            <line x1="12" y1="13" x2="12" y2="17" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                            <line x1="10" y1="15" x2="14" y2="15" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                        </svg>
                                        Google Agenda
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                @if ($upcoming->isNotEmpty())
                    <aside style="width:260px;flex-shrink:0;position:sticky;top:24px" class="cal-sidebar">
                        <div class="cal-upcoming">
                            <p class="cal-upcoming__title"><i class="bi bi-alarm-fill" style="margin-right:6px"></i>Próximos eventos</p>
                            @foreach ($upcoming as $ev)
                                @php $cat = $catOf($ev->category); @endphp
                                <div class="cal-upcoming-item">
                                    <span class="cal-upcoming-item__dot" style="background:{{ $cat['color'] }}"></span>
                                    <span class="cal-upcoming-item__title">{{ $ev->title }}</span>
                                    <span class="cal-upcoming-item__date">{{ $ev->date_start->format('d/m') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </aside>
                @endif
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
(function () {
    // Category filter (hides empty month groups)
    var filterBtns = document.querySelectorAll('.cal-filter-btn');
    var events = document.querySelectorAll('.cal-event');
    var groups = document.querySelectorAll('.cal-month-group');
    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            var cat = btn.getAttribute('data-cat');
            events.forEach(function (ev) { ev.style.display = (!cat || ev.getAttribute('data-cat') === cat) ? '' : 'none'; });
            groups.forEach(function (g) {
                var visible = Array.from(g.querySelectorAll('.cal-event')).some(function (e) { return e.style.display !== 'none'; });
                g.style.display = visible ? '' : 'none';
            });
        });
    });
})();
</script>
@if ($spotlight->isNotEmpty())
<script>
(function () {
    var EVTS = @json($spotlight);
    var focus = {{ (int) $spotFocus }};
    var total = EVTS.length;
    var Y_OFF = [0, 118, 210], SCALES = [1, 0.74, 0.56], OPACS = [1, 0.42, 0.18], BLURS = [0, 4, 8];
    var track = document.getElementById('calTrack');
    var prevBtn = document.getElementById('calPrev');
    var nextBtn = document.getElementById('calNext');
    var counter = document.getElementById('calCounter');
    if (!track) return;
    var MONTHS = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];

    // The legacy version concatenated raw titles into innerHTML (XSS); everything is escaped here.
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function hexAlpha(color, pct) { return color + Math.round(pct * 255).toString(16).padStart(2, '0'); }
    function fmtDate(str) { var p = str.split('-'); return { day: p[2], mon: MONTHS[+p[1] - 1], yr: p[0] }; }
    function fmtEndLabel(ev) { if (!ev.end || ev.end === ev.start) return ''; var p = ev.end.split('-'); return 'até ' + p[2] + '/' + p[1] + '/' + p[0]; }

    function makeItem(idx) {
        var ev = EVTS[idx], d = fmtDate(ev.start), end = fmtEndLabel(ev);
        var el = document.createElement('div');
        el.className = 'cal-spot__item';
        el.innerHTML =
            '<div class="cal-spot__card" style="--cc:' + esc(ev.color) + ';--cc-bg:' + esc(hexAlpha(ev.color, 0.13)) + '">' +
              '<div class="cal-spot__badge"><span class="cal-spot__badge-day">' + d.day + '</span><span class="cal-spot__badge-mon">' + d.mon + '</span><span class="cal-spot__badge-yr">' + d.yr + '</span></div>' +
              '<div class="cal-spot__info">' +
                '<span class="cal-spot__tag">' + esc(ev.cat) + '</span>' +
                '<h3 class="cal-spot__title">' + esc(ev.title) + '</h3>' +
                (ev.desc ? '<p class="cal-spot__desc">' + esc(ev.desc) + '</p>' : '') +
                '<div class="cal-spot__foot">' +
                  (end ? '<span class="cal-spot__range">' + end + '</span>' : '<span></span>') +
                  '<a class="cal-spot__gcal-link" href="' + esc(ev.gcal) + '" target="_blank" rel="noopener">' +
                    '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="8" y1="2" x2="8" y2="6" stroke-linecap="round"/><line x1="16" y1="2" x2="16" y2="6" stroke-linecap="round"/></svg>Google Agenda' +
                  '</a>' +
                '</div>' +
              '</div>' +
            '</div>';
        return el;
    }

    function applyPos(el, dist) {
        var ad = Math.abs(dist), hidden = ad > 2;
        var y = hidden ? Y_OFF[2] * 1.6 * Math.sign(dist || 1) : Y_OFF[ad] * Math.sign(dist);
        el.style.transform = 'translateY(calc(-50% + ' + y + 'px)) scale(' + (hidden ? 0.38 : SCALES[ad]) + ')';
        el.style.opacity = hidden ? 0 : OPACS[ad];
        el.style.filter = !hidden && BLURS[ad] > 0 ? 'blur(' + BLURS[ad] + 'px)' : '';
        el.style.zIndex = hidden ? '0' : String(10 - ad);
        el.style.pointerEvents = hidden ? 'none' : (ad === 0 ? 'auto' : 'none');
        el.setAttribute('data-active', ad === 0 ? '1' : '0');
        el.setAttribute('aria-hidden', ad === 0 ? 'false' : 'true');
    }

    var items = EVTS.map(function (_, idx) { var el = makeItem(idx); track.appendChild(el); return el; });

    function render(animate) {
        if (!animate) items.forEach(function (el) { el.style.transition = 'none'; });
        items.forEach(function (el, idx) { applyPos(el, idx - focus); });
        if (!animate) requestAnimationFrame(function () { requestAnimationFrame(function () { items.forEach(function (el) { el.style.transition = ''; }); }); });
        counter.textContent = 'Evento ' + (focus + 1) + ' de ' + total;
        prevBtn.disabled = focus <= 0;
        nextBtn.disabled = focus >= total - 1;
    }

    prevBtn.addEventListener('click', function () { if (focus > 0) { focus--; render(true); } });
    nextBtn.addEventListener('click', function () { if (focus < total - 1) { focus++; render(true); } });
    track.addEventListener('click', function (e) {
        var item = e.target.closest('.cal-spot__item');
        if (!item || item.getAttribute('data-active') === '1') return;
        var idx = items.indexOf(item);
        if (idx !== -1) { focus = idx; render(true); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowUp' && focus > 0) { focus--; render(true); e.preventDefault(); }
        if (e.key === 'ArrowDown' && focus < total - 1) { focus++; render(true); e.preventDefault(); }
    });
    var touchY = null;
    track.addEventListener('touchstart', function (e) { touchY = e.touches[0].clientY; }, { passive: true });
    track.addEventListener('touchend', function (e) {
        if (touchY === null) return;
        var dy = touchY - e.changedTouches[0].clientY;
        if (Math.abs(dy) > 40) {
            if (dy > 0 && focus < total - 1) { focus++; render(true); }
            if (dy < 0 && focus > 0) { focus--; render(true); }
        }
        touchY = null;
    }, { passive: true });
    render(false);
})();
</script>
@endif
@endpush
