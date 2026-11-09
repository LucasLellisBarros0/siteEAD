<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    protected $table = 'news';

    protected $fillable = [
        'title', 'excerpt', 'url', 'image_path', 'image_filename',
        'published_at', 'featured', 'sort_order', 'active', 'content_html', 'author',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'featured' => 'boolean',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Where the card points: the external link when set, else the internal page when
     * there is content, else nowhere. (The legacy stored content_html but never
     * showed it — cards without a link pointed to "#".)
     */
    public function link(): ?string
    {
        if (filled($this->url) && $this->url !== '#') {
            return $this->url;
        }

        return filled(trim(strip_tags((string) $this->content_html, '<img><iframe><video>'))) ? route('news.show', $this) : null;
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? \Illuminate\Support\Facades\Storage::url($this->image_path) : null;
    }

    /** Public home order (legacy NewsModel::getRegular): "Ordem", then newest. */
    public function scopePublicOrder($query)
    {
        return $query->where('active', true)->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id');
    }
}
