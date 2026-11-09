<?php

declare(strict_types=1);

namespace App\Domain\Cms\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Validation rule: an uploaded SVG is only accepted when it carries nothing
 * executable (scripts, event handlers, javascript: URLs, embedded HTML,
 * external references). Non-SVG files pass through untouched.
 *
 * Defense in depth with docker/nginx/default.conf, which serves every
 * /storage/*.svg with a CSP that forbids scripts — an SVG opened directly on
 * our domain would otherwise run with the site's origin (stored XSS).
 */
final class SafeSvg implements ValidationRule
{
    private const FORBIDDEN = [
        '/<\s*script/i',
        '/\son[a-z]+\s*=/i',
        '/javascript\s*:/i',
        '/<\s*foreignObject/i',
        '/<\s*(iframe|embed|object|use)\b/i',
        '/<!ENTITY/i',
        '/(xlink:)?href\s*=\s*["\']\s*(?!#|data:image\/(png|jpe?g|gif|webp);)/i',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value instanceof UploadedFile || !self::isSvg($value)) {
            return;
        }

        $svg = (string) file_get_contents($value->getRealPath());
        if (!str_contains($svg, '<svg')) {
            $fail('Arquivo SVG inválido.');

            return;
        }
        foreach (self::FORBIDDEN as $pattern) {
            if (preg_match($pattern, $svg)) {
                $fail('Este SVG contém código ou links externos e foi recusado por segurança. Exporte-o novamente como SVG simples ou use PNG.');

                return;
            }
        }
    }

    public static function isSvg(UploadedFile $file): bool
    {
        return strtolower($file->getClientOriginalExtension()) === 'svg'
            || in_array($file->getMimeType(), ['image/svg+xml', 'image/svg'], true);
    }
}
