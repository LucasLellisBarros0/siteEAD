<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualVideo extends Model
{
    public $timestamps = false;
    protected $fillable = ['category', 'title', 'video_url', 'sort_order'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ManualCategory::class, 'category', 'category_key');
    }
}
