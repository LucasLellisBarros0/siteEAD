<?php

declare(strict_types=1);

namespace App\Domain\Cms\Services;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Internal pages (content JSON `pages.{slug}`), served at /page/{slug}.
 * Port of the legacy AdminController::pages() rules:
 *  - slug is lowercased and limited to [a-z0-9-]; for new pages it's derived from the title;
 *  - renaming the slug moves the page (old slug stops existing);
 *  - show_nav / show_footer default to on; bg_color is a hex color;
 *  - content_html (rich text) replaces the old intro/blocks format when filled.
 */
final class PageService
{
    public function __construct(private readonly SiteContentRepositoryInterface $content)
    {
    }

    /** @return array<string, array<string, mixed>> slug => page */
    public function all(): array
    {
        return (array) $this->content->get('pages', []);
    }

    public function find(string $slug): ?array
    {
        $page = $this->all()[$slug] ?? null;

        return is_array($page) ? self::normalize($page) : null;
    }

    public function save(?string $oldSlug, string $slug, array $data): string
    {
        $slug = self::slugify($slug);
        if ($slug === '') {
            throw new RuntimeException('Slug inválido.');
        }

        $pages = $this->all();
        if ($slug !== $oldSlug && isset($pages[$slug])) {
            // Legacy silently overwrote the other page; refuse instead.
            throw new RuntimeException("Já existe uma página com o slug \"{$slug}\".");
        }

        if ($oldSlug !== null && $oldSlug !== $slug) {
            unset($pages[$oldSlug]);
        }

        $pages[$slug] = self::normalize($data);
        $this->content->set('pages', $pages);

        return $slug;
    }

    public function delete(string $slug): void
    {
        $pages = $this->all();
        unset($pages[$slug]);
        $this->content->set('pages', $pages);
    }

    public static function slugify(string $value): string
    {
        return trim((string) preg_replace('/-+/', '-', Str::slug(Str::ascii($value))), '-');
    }

    public static function normalize(array $page): array
    {
        $bg = (string) ($page['bg_color'] ?? '#ffffff');

        return [
            'title' => trim((string) ($page['title'] ?? '')),
            'show_nav' => (bool) ($page['show_nav'] ?? true),
            'show_footer' => (bool) ($page['show_footer'] ?? true),
            'bg_color' => preg_match('/^#[0-9a-fA-F]{6}$/', $bg) ? $bg : '#ffffff',
            'content_html' => (string) ($page['content_html'] ?? ''),
            // legacy format, still rendered when content_html is empty
            'intro' => (string) ($page['intro'] ?? ''),
            'blocks' => array_values((array) ($page['blocks'] ?? [])),
        ];
    }
}
