<div class="section">
    @if ($bannerUrl = \App\Domain\Cms\Support\NamedImage::url('manuals_banner'))
        <div class="manuals-banner"><img src="{{ $bannerUrl }}" alt="{{ $pageTitle }}" style="width:100%;display:block"></div>
    @endif
    <div class="container">
        <h1 class="section__title">{{ $pageTitle }}</h1>
        @if ($pageIntro)<p>{{ $pageIntro }}</p>@endif

        <div class="admin-form-actions">
            @foreach ($categories as $category)
                <button type="button" wire:click="selectCategory('{{ $category->category_key }}')"
                        class="admin-btn {{ $activeCategory === $category->category_key ? 'admin-btn--primary' : '' }}">
                    {{ $category->title }}
                </button>
            @endforeach
        </div>

        @foreach ($categories as $category)
            @continue($category->category_key !== $activeCategory)

            <h2>{{ $category->manuals_title ?: $category->title }}</h2>
            <div class="card-grid">
                @foreach ($category->manuals as $manual)
                    <div class="admin-card">
                        @if ($manual->image_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($manual->image_path) }}" alt="{{ $manual->title }}" style="max-width:100%">
                        @endif
                        <h3>{{ $manual->title }}</h3>
                        <p>{{ $manual->description }}</p>
                        @if ($manual->media_type === 'pdf')
                            <a class="btn" href="{{ $manual->pdf_path ? \Illuminate\Support\Facades\Storage::url($manual->pdf_path) : $manual->pdf_url }}" target="_blank">Abrir PDF</a>
                        @elseif ($manual->video_url)
                            <a class="btn" href="{{ $manual->video_url }}" target="_blank">Assistir vídeo</a>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($category->videos->isNotEmpty())
                <h2>{{ $category->videos_title ?: 'Vídeos' }}</h2>
                <div class="card-grid">
                    @foreach ($category->videos as $video)
                        <div class="admin-card">
                            <h3>{{ $video->title }}</h3>
                            @if ($video->video_url)
                                <iframe src="{{ $video->video_url }}" width="100%" height="220" frameborder="0" allowfullscreen></iframe>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div>
</div>
