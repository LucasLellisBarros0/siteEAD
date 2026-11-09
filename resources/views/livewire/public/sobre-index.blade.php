@php $title = $sobre['title'] ?? '' ?: 'Sobre o UNIVAG EAD'; @endphp
<div>
    {{-- Hero fullscreen --}}
    <section class="sobre-hero" id="sobre-hero">
        <div class="sobre-hero__bg-wrap">
            @if ($heroUrl)
                <div class="sobre-hero__bg" style="background-image:url('{{ $heroUrl }}')"></div>
            @else
                <div class="sobre-hero__bg sobre-hero__bg--fallback"></div>
            @endif
        </div>
        <div class="sobre-hero__overlay"></div>
        <div class="sobre-hero__content">
            <p class="sobre-hero__eyebrow">
                <span class="sobre-hero__eyebrow-line"></span>{{ $siteName }}<span class="sobre-hero__eyebrow-line"></span>
            </p>
            <h1 class="sobre-hero__title">{!! nl2br(e($title)) !!}</h1>
            <div class="sobre-hero__accent"></div>
            @if (!empty($sobre['subtitle']))
                <p class="sobre-hero__subtitle">{{ $sobre['subtitle'] }}</p>
            @endif
        </div>
        <button class="sobre-scroll-hint" id="sobre-scroll-hint" aria-label="Rolar para o conteúdo">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
    </section>

    {{-- Split: esquerda sticky (slideshow) + direita rola --}}
    <section class="sobre-split" id="sobre-split">
        <div class="sobre-split__left">
            <div class="sobre-slideshow" id="sobre-slideshow">
                @forelse ($slideUrls as $i => $url)
                    <div class="sobre-slide {{ $i === 0 ? 'is-active' : '' }}" style="background-image:url('{{ $url }}')"></div>
                @empty
                    @if ($heroUrl)
                        <div class="sobre-slide is-active" style="background-image:url('{{ $heroUrl }}')"></div>
                    @else
                        <div class="sobre-slide is-active" style="background:linear-gradient(145deg,#0d1266 0%,#1a237e 50%,#6a0572 100%)"></div>
                    @endif
                @endforelse
            </div>
            <div class="sobre-split__overlay"></div>
            <div class="sobre-split__label">
                <span class="sobre-split__eyebrow">{{ $siteName }}</span>
                <h2 class="sobre-split__title">{!! nl2br(e($title)) !!}</h2>
                <div class="sobre-split__accent"></div>
                @if (!empty($sobre['subtitle']))
                    <p class="sobre-split__subtitle">{{ $sobre['subtitle'] }}</p>
                @endif
            </div>
        </div>
        <div class="sobre-split__right">
            <div class="sobre-split__panel">
                @if (!empty($sobre['content_html']))
                    <div class="sobre-panel-rich">{!! $sobre['content_html'] !!}</div>
                @else
                    <div style="display:flex;align-items:center;justify-content:center;padding:80px 0;opacity:.3;flex-direction:column;gap:12px">
                        <i class="bi bi-file-text" style="font-size:3rem"></i>
                        <p style="margin:0;font-size:.9rem">Conteúdo ainda não cadastrado.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
(function () {
    var header = document.getElementById('sobre-header');
    var split = document.getElementById('sobre-split');
    var hint = document.getElementById('sobre-scroll-hint');
    /* Navbar transparente → sólida ao rolar */
    function update() { if (header) header.classList.toggle('sobre-header--scrolled', window.scrollY > 60); }
    if (hint && split) hint.addEventListener('click', function () { split.scrollIntoView({ behavior: 'smooth' }); });
    /* Slideshow automático (5s) */
    var slides = document.querySelectorAll('#sobre-slideshow .sobre-slide');
    if (slides.length > 1) {
        var current = 0;
        setInterval(function () {
            slides[current].classList.remove('is-active');
            current = (current + 1) % slides.length;
            slides[current].classList.add('is-active');
        }, 5000);
    }
    window.addEventListener('scroll', update, { passive: true });
    update();
})();
</script>
@endpush
