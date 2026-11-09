<?php

declare(strict_types=1);

namespace App\Domain\Cms\Support;

use App\Models\SiteImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Resolves a named media slot (favicon, logo_nav, logo_footer, course_img_0,
 * why_img_2, scholarships_cover, emec_qr...) to its public URL. Replaces the
 * legacy `/site-image?key=...` streaming endpoint — now the file lives on
 * the public disk and is served directly by the webserver.
 */
final class NamedImage
{
    public static function url(string $key): ?string
    {
        return Cache::rememberForever("site-image-url:{$key}", function () use ($key) {
            $image = SiteImage::query()->find($key);

            return $image ? Storage::url($image->image_path) : null;
        });
    }

    public static function exists(string $key): bool
    {
        return self::url($key) !== null;
    }

    public static function forget(string $key): void
    {
        Cache::forget("site-image-url:{$key}");
    }
}
