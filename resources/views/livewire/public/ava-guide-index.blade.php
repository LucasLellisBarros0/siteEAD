<div>
    <div class="ava-guide-hero">
        <div class="container">
            <h1 class="ava-guide-hero__title">{{ ($guide['title'] ?? '') ?: 'Como Acessar o AVA' }}</h1>
            @if (!empty($guide['subtitle']))
                <p class="ava-guide-hero__sub">{{ $guide['subtitle'] }}</p>
            @endif
        </div>
    </div>

    <section class="section" style="padding-top:64px;padding-bottom:72px">
        <div class="container">
            @if (!empty($guide['steps']))
                <div class="ava-guide-steps">
                    @foreach ($guide['steps'] as $i => $step)
                        @php $imgUrl = \App\Domain\Cms\Support\NamedImage::url('ava_step_img_' . ($step['img_key'] ?? $i)); @endphp
                        <div class="ava-step{{ $imgUrl ? '' : ' ava-step--no-media' }}">
                            <span class="ava-step__num">{{ $i + 1 }}</span>
                            <div class="ava-step__content">
                                <h3 class="ava-step__title">{{ $step['title'] ?? '' }}</h3>
                                <p class="ava-step__desc">{{ $step['description'] ?? '' }}</p>
                                @if (!empty($step['cta_label']) && !empty($step['cta_url']))
                                    <a href="{{ $step['cta_url'] }}" class="ava-step__cta" target="_blank" rel="noopener">
                                        {{ $step['cta_label'] }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </div>
                            <div class="ava-step__media">
                                @if ($imgUrl)
                                    <img src="{{ $imgUrl }}" alt="{{ $step['title'] ?? '' }}" class="ava-step__img">
                                @elseif (!empty($step['icon']))
                                    <i class="bi bi-{{ $step['icon'] }}" aria-hidden="true" style="font-size:4.5rem;color:var(--brand);opacity:.3"></i>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p style="text-align:center;opacity:.5">Passos em breve.</p>
            @endif
        </div>
    </section>
</div>
