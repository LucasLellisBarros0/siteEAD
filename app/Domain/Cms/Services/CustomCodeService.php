<?php

declare(strict_types=1);

namespace App\Domain\Cms\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\OutputStyle;

/**
 * Admin-provided custom code (legacy data/custom-head.html, custom-body.html,
 * custom.scss): HTML injected in <head> (GA, GTM, Pixel…), HTML injected before
 * </body> (VLibras, chatbots…) and SCSS compiled to CSS served at /custom-style.
 * Stored as rows in site_settings; reads are cached.
 */
final class CustomCodeService
{
    public const HEAD = 'custom_head_html';
    public const BODY = 'custom_body_html';
    public const SCSS = 'custom_scss';

    public function get(string $key): string
    {
        return Cache::rememberForever("custom-code:{$key}", fn () => (string) SiteSetting::query()->whereKey($key)->value('value'));
    }

    public function set(string $key, string $value): void
    {
        SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("custom-code:{$key}");
        if ($key === self::SCSS) {
            Cache::forget('custom-code:css');
        }
    }

    public function hasCss(): bool
    {
        return trim($this->get(self::SCSS)) !== '';
    }

    /** Version string for cache-busting the <link>. */
    public function cssVersion(): string
    {
        return substr(md5($this->get(self::SCSS)), 0, 10);
    }

    /** Compiled, minified CSS; a compile error is returned as a CSS comment (legacy behavior). */
    public function css(): string
    {
        return Cache::rememberForever('custom-code:css', function (): string {
            $scss = $this->get(self::SCSS);
            if (trim($scss) === '') {
                return '';
            }

            return self::compile($scss) ?? '/* SCSS compile error: ' . str_replace('*/', '', (string) self::lastError($scss)) . ' */';
        });
    }

    /** @return string|null CSS, or null on syntax error */
    public static function compile(string $scss): ?string
    {
        try {
            $compiler = new Compiler();
            $compiler->setOutputStyle(OutputStyle::COMPRESSED);

            return $compiler->compileString($scss)->getCss();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function lastError(string $scss): ?string
    {
        try {
            (new Compiler())->compileString($scss);

            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}
