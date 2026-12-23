@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/manuals.css') }}">
@endpush

<div>
{{-- Hero --}}
<section class="manuals-hero">
    @if ($bannerUrl = \App\Domain\Cms\Support\NamedImage::url('manuals_banner'))
        <div class="manuals-hero__img">
            <img src="{{ $bannerUrl }}" alt="{{ $pageTitle }}">
            <div class="manuals-hero__overlay"></div>
        </div>
    @endif
    <div class="container manuals-hero__content">
        <h1 class="manuals-hero__title">{{ $pageTitle }}</h1>
        @if ($pageIntro)
            <p class="manuals-hero__intro">{{ $pageIntro }}</p>
        @endif
    </div>
</section>

{{-- Navegação por categorias (pills/tabs) --}}
@if ($categories->isNotEmpty())
    <div class="manuals-nav-wrap">
        <div class="container">
            <div class="manuals-tabs" role="tablist" aria-label="Categorias de manuais">
                @foreach ($categories as $cat)
                    <button type="button"
                            wire:click="selectCategory('{{ $cat->category_key }}')"
                            class="manuals-tab{{ $activeCategory === $cat->category_key ? ' is-active' : '' }}"
                            role="tab"
                            aria-selected="{{ $activeCategory === $cat->category_key ? 'true' : 'false' }}"
                            aria-controls="panel-{{ $cat->category_key }}">
                        {{ $cat->title }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>
@endif

{{-- Conteúdo da categoria ativa --}}
<main class="manuals-main">
    <div class="container">
        @if ($activeCategoryModel)
            @php
                $cat = $activeCategoryModel;
                $manuals = $cat->manuals;
                $videos = $cat->videos;
            @endphp
            <div class="manuals-panel" id="panel-{{ $cat->category_key }}" role="tabpanel" wire:key="panel-{{ $cat->category_key }}">
                @if ($manuals->isNotEmpty())
                    @if ($cat->manuals_title)
                        <h2 class="manuals-section-title">{{ $cat->manuals_title }}</h2>
                    @endif
                    <div class="manuals-grid">
                        @foreach ($manuals as $manual)
                            @php
                                $isVideoType = $manual->media_type === 'video';
                                $embedUrl = $isVideoType ? \App\Domain\Cms\Support\VideoEmbed::url($manual->video_url) : null;
                                $cardHref = !$isVideoType
                                    ? ($manual->pdf_path ? \Illuminate\Support\Facades\Storage::url($manual->pdf_path) : $manual->pdf_url)
                                    : null;
                            @endphp
                            <article class="manual-card{{ $isVideoType ? ' manual-card--video' : '' }}" wire:key="manual-{{ $manual->id }}">
                                {{-- Fundo A4 --}}
                                @if ($manual->image_path)
                                    <div class="manual-card__bg">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($manual->image_path) }}" alt="{{ $manual->title }}">
                                    </div>
                                @else
                                    <div class="manual-card__bg manual-card__bg--placeholder">
                                        @if ($isVideoType)
                                            <svg width="64" height="64" viewBox="0 0 80 80" fill="none"><circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.12)" stroke="rgba(255,255,255,.3)" stroke-width="2"/><polygon points="32,24 60,40 32,56" fill="rgba(255,255,255,.9)"/></svg>
                                        @else
                                            <svg width="52" height="52" viewBox="0 0 24 24" fill="none"><rect x="4" y="2" width="12" height="18" rx="2" fill="rgba(255,255,255,.15)" stroke="rgba(255,255,255,.5)" stroke-width="1.5"/><path d="M8 7h6M8 10h6M8 13h4" stroke="rgba(255,255,255,.7)" stroke-width="1.5" stroke-linecap="round"/><path d="M14 2l4 4h-4V2z" fill="rgba(255,255,255,.4)"/></svg>
                                        @endif
                                    </div>
                                @endif

                                {{-- Badge fixo canto superior direito --}}
                                <div class="manual-card__play-badge">
                                    @if ($isVideoType)
                                        <svg width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true"><circle cx="14" cy="14" r="13" fill="rgba(0,0,0,.52)" stroke="rgba(255,255,255,.35)" stroke-width="1.5"/><polygon points="11,8 22,14 11,20" fill="white"/></svg>
                                    @else
                                        <svg width="28" height="30" viewBox="0 0 28 30" fill="none" aria-hidden="true">
                                            <rect x="1" y="1" width="18" height="22" rx="3" fill="rgba(0,0,0,.52)" stroke="rgba(255,255,255,.35)" stroke-width="1.5"/>
                                            <path d="M13 1 L19 7 L13 7 Z" fill="rgba(255,255,255,.25)" stroke="rgba(255,255,255,.35)" stroke-width="1"/>
                                            <line x1="5" y1="11" x2="15" y2="11" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round"/>
                                            <line x1="5" y1="14" x2="15" y2="14" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round"/>
                                            <line x1="5" y1="17" x2="11" y2="17" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round"/>
                                            <rect x="8" y="19" width="19" height="10" rx="3" fill="#e53935"/>
                                            <text x="17.5" y="27" font-family="Arial,sans-serif" font-weight="800" font-size="6.5" fill="white" text-anchor="middle">PDF</text>
                                        </svg>
                                    @endif
                                </div>

                                {{-- Overlay hover --}}
                                <div class="manual-card__overlay">
                                    <div class="manual-card__hover-icon">
                                        @if ($isVideoType)
                                            <svg width="80" height="80" viewBox="0 0 80 80" fill="none" aria-hidden="true"><circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2.5"/><polygon points="32,22 62,40 32,58" fill="white"/></svg>
                                        @else
                                            <svg width="72" height="80" viewBox="0 0 72 80" fill="none" aria-hidden="true">
                                                <rect x="4" y="2" width="48" height="60" rx="5" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2"/>
                                                <path d="M36 2 L52 18 L36 18 Z" fill="rgba(255,255,255,.35)" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linejoin="round"/>
                                                <line x1="13" y1="30" x2="43" y2="30" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round"/>
                                                <line x1="13" y1="38" x2="43" y2="38" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round"/>
                                                <line x1="13" y1="46" x2="32" y2="46" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round"/>
                                                <rect x="0" y="54" width="72" height="26" rx="6" fill="#e53935"/>
                                                <path d="M10 63 L10 77 M10 63 L16 63 Q20 63 20 68 Q20 73 16 73 L10 73" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                                <path d="M25 63 L25 77 M25 63 L30 63 Q37 63 37 70 Q37 77 30 77 L25 77" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                                <path d="M42 63 L42 77 M42 63 L52 63 M42 70 L50 70" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                            </svg>
                                        @endif
                                    </div>

                                    <div class="manual-card__overlay-inner">
                                        <h3>{{ $manual->title }}</h3>
                                        @if ($manual->description)
                                            <p>{{ $manual->description }}</p>
                                        @endif

                                        @if ($isVideoType && $embedUrl)
                                            <button type="button" class="btn-manual btn-manual--video" data-modal-embed="{{ $embedUrl }}" data-modal-title="{{ $manual->title }}">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="11" fill="rgba(255,255,255,.2)"/><polygon points="10,7.5 18,12 10,16.5" fill="currentColor"/></svg>
                                                Assista já
                                            </button>
                                        @elseif ($isVideoType)
                                            <span class="btn-manual btn-manual--na">Vídeo não disponível</span>
                                        @elseif ($cardHref)
                                            <a class="btn-manual" href="{{ $cardHref }}" target="_blank" rel="noopener">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
                                                Baixar Manual
                                            </a>
                                        @else
                                            <span class="btn-manual btn-manual--na">Arquivo não disponível</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Título sempre visível na base --}}
                                <div class="manual-card__footer">
                                    <span>{{ $manual->title }}</span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                @if ($videos->isNotEmpty())
                    <div class="manuals-videos-section">
                        <h2 class="manuals-section-title">{{ $cat->videos_title ?: 'Vídeos Tutoriais' }}</h2>
                        <div class="manuals-videos-grid">
                            @foreach ($videos as $video)
                                @continue(!($embed = \App\Domain\Cms\Support\VideoEmbed::url($video->video_url)))
                                @php $thumb = \App\Domain\Cms\Support\VideoEmbed::thumbnail($video->video_url); @endphp
                                <article class="manual-video-card" wire:key="video-{{ $video->id }}">
                                    <div class="manual-video-frame">
                                        <button type="button" class="manual-video-frame--clickable" data-modal-embed="{{ $embed }}" data-modal-title="{{ $video->title }}" aria-label="Assistir: {{ $video->title }}">
                                            @if ($thumb)
                                                <img src="{{ $thumb }}" alt="" class="manual-video-frame__thumb">
                                            @else
                                                <div class="manual-video-frame__placeholder"></div>
                                            @endif
                                            <span class="manual-video-frame__play">
                                                <svg width="56" height="56" viewBox="0 0 80 80" fill="none" aria-hidden="true">
                                                    <circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2.5"/>
                                                    <polygon points="32,22 62,40 32,58" fill="white"/>
                                                </svg>
                                            </span>
                                        </button>
                                    </div>
                                    @if ($video->title)
                                        <p class="manual-video-card__title">{{ $video->title }}</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($manuals->isEmpty() && $videos->isEmpty())
                    <div class="manuals-empty">
                        <span>&#128196;</span>
                        <p>Nenhum conteúdo disponível nesta categoria ainda.</p>
                    </div>
                @endif
            </div>
        @else
            <div class="manuals-empty">
                <span>&#128196;</span>
                <p>Nenhuma categoria de manuais cadastrada ainda.</p>
            </div>
        @endif
    </div>
</main>

{{-- Modal de vídeo --}}
<div id="video-modal" class="vmodal" role="dialog" aria-modal="true" aria-label="Vídeo" hidden>
    <div class="vmodal__backdrop"></div>
    <div class="vmodal__box">
        <div class="vmodal__header">
            <p class="vmodal__title"></p>
            <div class="vmodal__header-actions">
                <button class="vmodal__fullscreen" aria-label="Tela cheia">
                    <svg class="vmodal__fullscreen-icon" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M4 9h2V5h4V3H4v6zm2 10H4v-6h2v4h4v2H4zm14-6h-2v4h-4v2h6v-6zm-6-10v2h4v4h2V3h-6z"/>
                    </svg>
                </button>
                <button class="vmodal__close" aria-label="Fechar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
                </button>
            </div>
        </div>
        <div class="vmodal__frame">
            <iframe id="video-modal-iframe" src="" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
        </div>
    </div>
</div>

@script
<script>
    (function () {
        var modal = document.getElementById('video-modal');
        var box = modal.querySelector('.vmodal__box');
        var iframe = document.getElementById('video-modal-iframe');
        var titleEl = modal.querySelector('.vmodal__title');
        var closeBtn = modal.querySelector('.vmodal__close');
        var backdrop = modal.querySelector('.vmodal__backdrop');
        var fsBtn = modal.querySelector('.vmodal__fullscreen');
        var fsIconPath = modal.querySelector('.vmodal__fullscreen-icon path');
        var EXPAND_PATH = 'M4 9h2V5h4V3H4v6zm2 10H4v-6h2v4h4v2H4zm14-6h-2v4h-4v2h6v-6zm-6-10v2h4v4h2V3h-6z';
        var COMPRESS_PATH = 'M14 10h6V8h-4V4h-2v6zM4 16h4v4h2v-6H4v2zm6-12H8v4H4v2h6V4zm4 16h2v-4h4v-2h-6v6z';

        function fullscreenElement() {
            return document.fullscreenElement || document.webkitFullscreenElement || null;
        }

        function requestFullscreen(el) {
            var fn = el.requestFullscreen || el.webkitRequestFullscreen;
            if (fn) fn.call(el);
        }

        function exitFullscreen() {
            var fn = document.exitFullscreen || document.webkitExitFullscreen;
            if (fn) fn.call(document);
        }

        function toggleFullscreen() {
            if (fullscreenElement() === box) {
                exitFullscreen();
            } else {
                requestFullscreen(box);
            }
        }

        function syncFullscreenIcon() {
            var isFs = fullscreenElement() === box;
            fsIconPath.setAttribute('d', isFs ? COMPRESS_PATH : EXPAND_PATH);
            fsBtn.setAttribute('aria-label', isFs ? 'Sair da tela cheia' : 'Tela cheia');
        }

        function openModal(embedUrl, title) {
            iframe.src = embedUrl + '?autoplay=1&rel=0';
            titleEl.textContent = title || '';
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            closeBtn.focus();
        }

        function closeModal() {
            if (fullscreenElement() === box) exitFullscreen();
            iframe.src = '';
            modal.hidden = true;
            document.body.style.overflow = '';
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-modal-embed]');
            if (btn) {
                e.preventDefault();
                openModal(btn.dataset.modalEmbed, btn.dataset.modalTitle);
            }
        });

        closeBtn.addEventListener('click', closeModal);
        backdrop.addEventListener('click', closeModal);
        fsBtn.addEventListener('click', toggleFullscreen);
        document.addEventListener('fullscreenchange', syncFullscreenIcon);
        document.addEventListener('webkitfullscreenchange', syncFullscreenIcon);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.hidden && fullscreenElement() !== box) closeModal();
        });
    })();
</script>
@endscript
</div>
