<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManualCategory extends Model
{
    protected $table = 'manual_categories';
    protected $primaryKey = 'category_key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['category_key', 'title', 'manuals_title', 'videos_title', 'sort_order'];

    public function manuals(): HasMany
    {
        return $this->hasMany(Manual::class, 'category', 'category_key')->orderBy('sort_order');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(ManualVideo::class, 'category', 'category_key')->orderBy('sort_order');
    }
}
