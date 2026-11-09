<div class="page">
    <div class="container" style="padding-top:48px;padding-bottom:64px">
        <article class="news-article">
            <h1 class="section__title" style="text-align:left">{{ $news->title }}</h1>
            <p class="news-article__meta">
                {{ $news->published_at->format('d/m/Y') }}@if ($news->author) · {{ $news->author }}@endif
            </p>
            @if ($news->imageUrl())
                <img class="news-article__cover" src="{{ $news->imageUrl() }}" alt="{{ $news->title }}">
            @endif
            {{-- Rich content from the admin editor (trusted: only logged-in admins write it), same as CMS pages. --}}
            <div class="page__rich-content">{!! $news->content_html !!}</div>
            <p style="margin-top:40px"><a href="{{ route('home') }}#noticias" class="news-article__back"><i class="bi bi-arrow-left"></i> Voltar para as notícias</a></p>
        </article>
    </div>
</div>
