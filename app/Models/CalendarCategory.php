<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarCategory extends Model
{
    public $timestamps = false;

    /**
     * Legacy slug scheme: "cat_ID" assigned right after insert (built-in defaults
     * keep their readable slugs). Imported categories keep their legacy slug with
     * a new id, so the generated slug is made unique instead of assumed free.
     */
    protected static function booted(): void
    {
        static::created(function (self $category) {
            if ($category->slug !== '' && $category->slug !== null) {
                return;
            }
            $slug = 'cat_' . $category->id;
            for ($n = 2; static::query()->where('slug', $slug)->whereKeyNot($category->id)->exists(); $n++) {
                $slug = 'cat_' . $category->id . '_' . $n;
            }
            $category->forceFill(['slug' => $slug])->saveQuietly();
        });
    }
    protected $fillable = ['slug', 'name', 'color_primary', 'color_secondary', 'sort_order'];
}
