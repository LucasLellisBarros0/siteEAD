{{--
    Port of legacy app/Views/public/home.php. Footer (e-MEC, redes sociais,
    copyright), cookie banner and custom head/body code live in
    components/layouts/public.blade.php. Card images from the legacy named
    images course_img_N / why_img_N are moved onto the cards by legacy:import.
    Pending (docs/legacy-gaps.md): news carousel above 4 items.
--}}
<div>
    <section class="hero">
        <div class="hero__track" data-carousel>
            @foreach ($heroSlides as $index => $slide)
                <article class="hero__slide {{ $index === 0 ? 'is-active' : '' }}">
                    @php
                        $desktopSrc = \App\Domain\Cms\Services\HeroBannerService::url($slide['image'] ?? '');
                        $mobileSrc = \App\Domain\Cms\Services\HeroBannerService::url($slide['image_mobile'] ?? '');
                    @endphp
                    @if ($desktopSrc || $mobileSrc)
                        {{-- Arte mobile (≤768px) quando existir; senão a desktop vale para todos. --}}
                        <picture>
                            @if ($mobileSrc)<source media="(max-width:768px)" srcset="{{ $mobileSrc }}">@endif
                            <img class="hero__bg" src="{{ $desktopSrc ?: $mobileSrc }}" alt="banner" @if (!$loop->first) loading="lazy" @endif>
                        </picture>
                    @endif
                    @php
                        $hasCta = !empty($slide['cta_label']) && !empty($slide['cta_url']);
                        $hasCta2 = !empty($slide['secondary_cta_label']) && !empty($slide['secondary_cta_url']);
                    @endphp
                    @if ($hasCta || $hasCta2)
                        <div class="hero__buttons">
                            @if ($hasCta)<a class="hero__btn hero__btn--primary" href="{{ $slide['cta_url'] }}">{{ $slide['cta_label'] }}</a>@endif
                            @if ($hasCta2)<a class="hero__btn hero__btn--secondary" href="{{ $slide['secondary_cta_url'] }}">{{ $slide['secondary_cta_label'] }}</a>@endif
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
        <button class="hero__arrow hero__arrow--prev" type="button" data-carousel-prev>&#8249;</button>
        <button class="hero__arrow hero__arrow--next" type="button" data-carousel-next>&#8250;</button>
        <div class="hero__dots">
            @foreach ($heroSlides as $index => $slide)
                <button type="button" class="{{ $index === 0 ? 'is-active' : '' }}" data-carousel-dot="{{ $index + 1 }}"></button>
            @endforeach
        </div>
    </section>

    @if (!empty($content['why_univag']['cards']))
        <section class="section section--dark" id="porque-univag">
            <div class="container">
                <h2 class="section__title section__title--light">{{ $content['why_univag']['title'] }}</h2>
                <div class="card-grid card-grid--4">
                    @foreach ($content['why_univag']['cards'] as $card)
                        @php
                            $slug = $card['slug'] ?? '';
                            $cardUrl = !empty($card['url']) ? $card['url']
                                : ($slug === 'manuais' ? route('manuals.index') : ($slug !== '' ? route('page.show', $slug) : '#'));
                        @endphp
                        <a class="feature-card" href="{{ $cardUrl }}" @if (!empty($card['filter_color'])) style="--fc-filter:{{ $card['filter_color'] }}" @endif>
                            @if (!empty($card['image']))
                                <div class="feature-card__img-wrap"><img src="{{ $card['image'] }}" alt="{{ $card['title'] }}"></div>
                            @endif
                            @php $ci = (string) ($card['icon'] ?? ''); @endphp
                            <span class="feature-card__icon">{!! str_starts_with($ci, 'bi-') ? '<i class="bi ' . e($ci) . '" aria-hidden="true"></i>' : e($ci) !!}</span>
                            <h3>{{ $card['title'] }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (!empty($content['courses']['items']))
        <section class="section" id="cursos">
            <div class="container">
                <div class="card-grid card-grid--courses">
                    @foreach ($content['courses']['items'] as $course)
                        @continue(empty($course['title']))
                        <a class="course-card" href="{{ $course['url'] ?? '#' }}"
                           style="{{ !empty($course['image']) ? "background-image: linear-gradient(rgba(10,20,90,.78),rgba(10,20,90,.78)), url('{$course['image']}')" : 'background:#1a2a6c' }}">
                            <h3>{{ $course['title'] }}</h3>
                            @if (!empty($course['tags']))
                                <div class="course-card__tags">
                                    @foreach ($course['tags'] as $tag)<span>{{ $tag }}</span>@endforeach
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($modalities->isNotEmpty())
        <section class="section section--soft" id="modalidades">
            <div class="container">
                <h2 class="section__title">{{ $content['modalities']['title'] ?? 'Modalidades' }}</h2>
                <div class="modality-list">
                    @foreach ($modalities as $index => $item)
                        <article class="modality {{ $index % 2 === 1 ? 'modality--reverse' : '' }}">
                            @if ($item->image_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($item->image_path) }}" alt="{{ $item->title }}">
                            @endif
                            <div class="modality__content">
                                <h3>{{ $item->title }}</h3>
                                @if ($item->content)
                                    <div class="modality__text" id="mtext-{{ $item->id }}">
                                        <p>{!! nl2br(e($item->content)) !!}</p>
                                    </div>
                                    <button class="modality__read-more" onclick="modalityToggle(this)" aria-expanded="false">Leia Mais</button>
                                @endif
                                @if ($item->cta_label && $item->cta_url)
                                    <a class="btn" href="{{ $item->cta_url }}">{{ $item->cta_label }}</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @php
        $scholarships = $content['scholarships'] ?? [];
        $scholarshipItems = array_filter($scholarships['items'] ?? [], fn ($i) => !empty($i['label']));
        $scholarshipsCover = \App\Domain\Cms\Support\NamedImage::url('scholarships_cover');
    @endphp
    {{-- Legacy rule: shown when enabled AND (has items OR has cover); without cover the content spans full width. --}}
    @if (!empty($scholarships['enabled']) && ($scholarshipItems || $scholarshipsCover))
        <section class="bolsas" id="bolsas">
            <div class="bolsas__inner">
                @if ($scholarshipsCover)
                    <div class="bolsas__img"><img src="{{ $scholarshipsCover }}" alt=""></div>
                @endif
                <div class="bolsas__content {{ $scholarshipsCover ? '' : 'bolsas__content--full' }}">
                    @if (!empty($scholarships['title']))<h2 class="bolsas__title">{{ $scholarships['title'] }}</h2>@endif
                    @if ($scholarshipItems)
                        <div class="bolsas__grid">
                            @foreach ($scholarshipItems as $item)
                                <a class="bolsas__item" href="{{ $item['url'] ?? '#' }}"><span class="bolsas__tri"></span>{{ $item['label'] }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($newsFeatured || $newsRegular->isNotEmpty())
        <section class="section" id="noticias">
            <div class="container">
                <h2 class="section__title">{{ $content['news']['title'] ?? 'Notícias' }}</h2>

                @if ($newsFeatured)
                    @php $featuredLink = $newsFeatured->link(); $featuredImg = $newsFeatured->imageUrl(); @endphp
                    <{{ $featuredLink ? 'a' : 'div' }} class="news-featured" @if ($featuredLink) href="{{ $featuredLink }}" @if (str_starts_with((string) $newsFeatured->url, 'http')) target="_blank" rel="noopener" @endif @endif>
                        @if ($featuredImg)
                            <div class="news-featured__bg" style="background-image:url('{{ $featuredImg }}')"></div>
                            <div class="news-featured__img-col"><img src="{{ $featuredImg }}" alt="{{ $newsFeatured->title }}"></div>
                        @else
                            <div class="news-featured__img-col"></div>
                        @endif
                        <div class="news-featured__body">
                            <span>{{ $newsFeatured->published_at->format('d/m/Y') }}</span>
                            <h3>{{ $newsFeatured->title }}</h3>
                            @if ($newsFeatured->excerpt)<p>{{ $newsFeatured->excerpt }}</p>@endif
                        </div>
                    </{{ $featuredLink ? 'a' : 'div' }}>
                @endif

                @if ($newsRegular->isNotEmpty())
                    {{-- Legacy rule: up to 4 in a grid; more than 4 become a scrollable carousel. --}}
                    @php $useCarousel = $newsRegular->count() > 4; @endphp
                    @if ($useCarousel)
                        <div class="news-carousel" data-news-carousel>
                            <button type="button" class="news-carousel__btn news-carousel__btn--prev" aria-label="Anterior"><i class="bi bi-chevron-left"></i></button>
                            <div class="news-carousel__track">
                    @else
                        <div class="news-grid">
                    @endif
                        @foreach ($newsRegular as $item)
                            @php $link = $item->link(); @endphp
                            <{{ $link ? 'a' : 'div' }} class="news-card" @if ($link) href="{{ $link }}" @if (str_starts_with((string) $item->url, 'http')) target="_blank" rel="noopener" @endif @endif wire:key="news-{{ $item->id }}">
                                @if ($item->image_path)
                                    <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" loading="lazy">
                                @else
                                    <div style="height:220px;background:#e0e4f0;"></div>
                                @endif
                                <span>{{ $item->published_at->format('d/m/Y') }}</span>
                                <h3>{{ $item->title }}</h3>
                            </{{ $link ? 'a' : 'div' }}>
                        @endforeach
                    @if ($useCarousel)
                            </div>
                            <button type="button" class="news-carousel__btn news-carousel__btn--next" aria-label="Próxima"><i class="bi bi-chevron-right"></i></button>
                        </div>
                    @else
                        </div>
                    @endif
                @endif
            </div>
        </section>
    @endif

    @script
    <script>
        function modalityToggle(btn) {
            var el = btn.previousElementSibling;
            var expanded = el.classList.toggle('is-expanded');
            el.style.maxHeight = expanded ? el.scrollHeight + 'px' : '160px';
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            btn.textContent = expanded ? 'Leia Menos' : 'Leia Mais';
        }

        // News carousel (legacy home.php): arrows scroll one card at a time.
        document.querySelectorAll('[data-news-carousel]').forEach(function (carousel) {
            var track = carousel.querySelector('.news-carousel__track');
            function step(dir) {
                var card = track.querySelector('.news-card');
                if (card) track.scrollBy({ left: dir * (card.offsetWidth + 24), behavior: 'smooth' });
            }
            carousel.querySelector('.news-carousel__btn--prev').addEventListener('click', function () { step(-1); });
            carousel.querySelector('.news-carousel__btn--next').addEventListener('click', function () { step(1); });
        });
    </script>
    @endscript
</div>
