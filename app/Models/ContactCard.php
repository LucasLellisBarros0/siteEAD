<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\StringList;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class ContactCard extends Model
{
    /** Default icon + color per detail section (legacy ContactModel::parseIconConfig). */
    public const ICON_DEFAULTS = [
        'hours' => ['label' => 'Horário de atendimento', 'icon' => 'bi-clock-fill', 'color' => '#6366f1'],
        'phone' => ['label' => 'Telefones', 'icon' => 'bi-telephone-fill', 'color' => '#1d23b8'],
        'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'bi-whatsapp', 'color' => '#25d366'],
        'email' => ['label' => 'E-mails', 'icon' => 'bi-envelope-fill', 'color' => '#fd429f'],
        'address' => ['label' => 'Localização', 'icon' => 'bi-geo-alt-fill', 'color' => '#ef4444'],
    ];

    protected $fillable = [
        'title', 'phones', 'whatsapps', 'emails', 'sort_order', 'active',
        'hours', 'address', 'maps_embed', 'icon_config', 'show_tutors',
        'image_path', 'image_filename', 'local_image_path', 'local_image_filename',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'show_tutors' => 'boolean',
            'sort_order' => 'integer',
            'phones' => StringList::class,
            'whatsapps' => StringList::class,
            'emails' => StringList::class,
            'icon_config' => 'array',
        ];
    }

    /** Icon + color of a detail section, falling back to the legacy defaults. */
    public function sectionStyle(string $section): array
    {
        $default = self::ICON_DEFAULTS[$section];
        $custom = (array) (($this->icon_config ?? [])[$section] ?? []);

        return [
            'icon' => preg_match('/^bi-[a-z0-9-]+$/', (string) ($custom['icon'] ?? '')) ? $custom['icon'] : $default['icon'],
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($custom['color'] ?? '')) ? $custom['color'] : $default['color'],
        ];
    }

    /**
     * Google Maps embed: admins often paste the whole <iframe>; only its src is
     * kept (legacy help: "copie só o src"), and only Google Maps URLs are accepted
     * so the field can't embed an arbitrary page on the site.
     */
    protected function mapsEmbed(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => self::normalizeMapsEmbed($value));
    }

    public static function normalizeMapsEmbed(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/<iframe[^>]+src\s*=\s*["\']([^"\']+)["\']/i', $value, $m)) {
            $value = html_entity_decode($m[1]);
        }

        return self::isGoogleMapsUrl($value) ? $value : null;
    }

    public static function isGoogleMapsUrl(string $url): bool
    {
        return (bool) preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed\?#i', $url)
            || (bool) preg_match('#^https://maps\.google\.[a-z.]+/maps\?.*output=embed#i', $url);
    }
}
