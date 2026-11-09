<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A list of strings stored as a JSON array (legacy ContactModel::encodeList format).
 * Reading also tolerates plain text with one item per line, so rows saved before
 * the column was treated as a list still come back as a list.
 */
final class StringList implements CastsAttributes
{
    /** @return list<string> */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $decoded = json_decode((string) $value, true);
        $items = is_array($decoded) ? $decoded : preg_split('/\R/', (string) $value);

        return self::clean($items);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $items = self::clean(is_array($value) ? $value : preg_split('/\R/', (string) $value));

        return $items === [] ? null : json_encode($items, JSON_UNESCAPED_UNICODE);
    }

    /** @return list<string> */
    private static function clean(array $items): array
    {
        return array_values(array_filter(array_map(fn ($v) => trim((string) $v), $items), fn ($v) => $v !== ''));
    }
}
