<?php

declare(strict_types=1);

namespace App\Domain\Cms\Repositories;

/**
 * Flexible homepage-builder content (hero slides, menus, footer, courses,
 * "por que univag", bolsas...), replacing the legacy `content_store` JSON
 * blob + includes/storage.php::content_data()/save_content(). Kept as JSON
 * on purpose (it is an admin-editable free-form document, not a relational
 * aggregate) but always accessed through this interface — never through
 * the Eloquent model directly — so callers depend on an abstraction (DIP).
 */
interface SiteContentRepositoryInterface
{
    /** Full content tree, merged with {@see defaults()} for any missing key. */
    public function all(): array;

    /** Dot-notation get, e.g. get('hero.slides'). */
    public function get(string $key, mixed $default = null): mixed;

    /** Dot-notation set + persist. */
    public function set(string $key, mixed $value): void;

    /** Replace the whole tree and persist. */
    public function save(array $content): void;

    /** Baseline content used to seed a fresh install and to fill gaps. */
    public function defaults(): array;
}
