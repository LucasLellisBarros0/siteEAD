<?php

declare(strict_types=1);

namespace App\Domain\Cms\Support;

/** Port of the legacy includes/functions.php::youtube_embed_url(). */
final class VideoEmbed
{
    public static function url(?string $url): ?string
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('~(?:youtube\.com/watch\?(?:.*&)?v=|youtu\.be/)([A-Za-z0-9_-]{5,20})~', $trimmed, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        if (preg_match('~youtube\.com/embed/([A-Za-z0-9_-]{5,20})~', $trimmed, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d{5,12})~', $trimmed, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }

        return null;
    }

    /**
     * A static preview image for the "play" thumbnail — YouTube serves one at a
     * predictable URL; Vimeo's requires an oEmbed API call, so callers fall back
     * to a plain placeholder for it (same visual language as a manual with no cover).
     */
    public static function thumbnail(?string $url): ?string
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/)|youtu\.be/)([A-Za-z0-9_-]{5,20})~', $trimmed, $m)) {
            return "https://img.youtube.com/vi/{$m[1]}/hqdefault.jpg";
        }

        return null;
    }
}
