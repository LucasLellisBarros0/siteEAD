<div class="page" @if ($page['bg_color'] !== '#ffffff') style="background:{{ $page['bg_color'] }}" @endif>
    <div class="container" style="padding-top:48px;padding-bottom:64px">
        @if ($page['content_html'] !== '')
            {{-- Rich content from the admin editor (trusted: only logged-in admins write it). --}}
            <div class="page__rich-content">{!! $page['content_html'] !!}</div>
        @else
            {{-- Old format: title + intro + blocks --}}
            <h1 class="section__title">{{ $page['title'] }}</h1>
            @if ($page['intro'] !== '')
                <p class="page__intro">{{ $page['intro'] }}</p>
            @endif
            @if ($page['blocks'] !== [])
                <div class="page__blocks">
                    @foreach ($page['blocks'] as $block)
                        <article class="page-block">
                            <h2>{{ $block['title'] ?? '' }}</h2>
                            <p>{!! nl2br(e($block['content'] ?? '')) !!}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>
