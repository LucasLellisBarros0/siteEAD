<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Manual extends Model
{
    protected $fillable = [
        'category', 'title', 'description',
        'image_path', 'image_filename',
        'media_type', 'pdf_url', 'pdf_path', 'pdf_filename', 'video_url',
        'sort_order',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ManualCategory::class, 'category', 'category_key');
    }
}
