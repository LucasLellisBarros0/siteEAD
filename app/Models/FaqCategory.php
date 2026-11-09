<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaqCategory extends Model
{
    public $timestamps = false;

    /**
     * Legacy slug scheme: "faq_ID" assigned right after insert (built-in defaults
     * keep their readable slugs). Imported categories keep their legacy slug with
     * a new id, so the generated slug is made unique instead of assumed free.
     */
    protected static function booted(): void
    {
        static::created(function (self $category) {
            if ($category->slug !== '' && $category->slug !== null) {
                return;
            }
            $slug = 'faq_' . $category->id;
            for ($n = 2; static::query()->where('slug', $slug)->whereKeyNot($category->id)->exists(); $n++) {
                $slug = 'faq_' . $category->id . '_' . $n;
            }
            $category->forceFill(['slug' => $slug])->saveQuietly();
        });
    }
    protected $fillable = ['slug', 'name', 'sort_order'];
}
