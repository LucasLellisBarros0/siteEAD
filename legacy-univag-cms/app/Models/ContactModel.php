<?php

declare(strict_types=1);

namespace App\Models;

final class ContactModel
{
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function __construct()
    {
        $pdo = get_pdo();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS contact_cards (
                id                   INT AUTO_INCREMENT PRIMARY KEY,
                title                VARCHAR(255) NOT NULL,
                phones               TEXT,
                whatsapps            TEXT,
                emails               TEXT,
                sort_order           INT          NOT NULL DEFAULT 0,
                active               TINYINT(1)   NOT NULL DEFAULT 1,
                hours                TEXT,
                address              TEXT,
                maps_embed           TEXT,
                image_data           LONGBLOB,
                image_mime           VARCHAR(100),
                image_filename       VARCHAR(255),
                local_image_data     LONGBLOB,
                local_image_mime     VARCHAR(100),
                local_image_filename VARCHAR(255),
                updated_at           TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                created_at           TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
            )"
        );
        foreach ([
            "ALTER TABLE contact_cards ADD COLUMN phones TEXT",
            "ALTER TABLE contact_cards ADD COLUMN whatsapps TEXT",
            "ALTER TABLE contact_cards ADD COLUMN emails TEXT",
            "ALTER TABLE contact_cards ADD COLUMN hours TEXT",
            "ALTER TABLE contact_cards ADD COLUMN address TEXT",
            "ALTER TABLE contact_cards ADD COLUMN maps_embed TEXT",
            "ALTER TABLE contact_cards ADD COLUMN local_image_data LONGBLOB",
            "ALTER TABLE contact_cards ADD COLUMN local_image_mime VARCHAR(100)",
            "ALTER TABLE contact_cards ADD COLUMN local_image_filename VARCHAR(255)",
            "ALTER TABLE contact_cards ADD COLUMN icon_config TEXT DEFAULT NULL",
            "ALTER TABLE contact_cards ADD COLUMN show_tutors TINYINT(1) DEFAULT 0",
        ] as $sql) {
            try { $pdo->exec($sql); } catch (\Throwable) {}
        }
    }

    // ── Read ─────────────────────────────────────────────────────────────

    public function all(): array
    {
        $rows = get_pdo()->query(
            "SELECT id, title, phones, whatsapps, emails, sort_order, active,
                    hours, address, maps_embed, icon_config, show_tutors,
                    image_mime, image_filename,
                    local_image_mime, local_image_filename, updated_at
             FROM contact_cards ORDER BY sort_order ASC, id ASC"
        )->fetchAll() ?: [];
        return array_map([$this, 'decodeJson'], $rows);
    }

    public function active(): array
    {
        $rows = get_pdo()->query(
            "SELECT id, title, phones, whatsapps, emails, sort_order,
                    hours, address, maps_embed, icon_config, show_tutors,
                    image_mime, image_filename,
                    local_image_mime, local_image_filename, updated_at
             FROM contact_cards WHERE active = 1
             ORDER BY sort_order ASC, id ASC"
        )->fetchAll() ?: [];
        return array_map([$this, 'decodeJson'], $rows);
    }

    public function count(): int
    {
        return (int) get_pdo()->query("SELECT COUNT(*) FROM contact_cards")->fetchColumn();
    }

    public function hasImage(int $id): bool
    {
        $stmt = get_pdo()->prepare(
            "SELECT COUNT(*) FROM contact_cards WHERE id = ? AND image_data IS NOT NULL"
        );
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getImage(int $id): ?array
    {
        $stmt = get_pdo()->prepare(
            "SELECT image_data, image_mime, image_filename, updated_at FROM contact_cards WHERE id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function hasLocalImage(int $id): bool
    {
        $stmt = get_pdo()->prepare(
            "SELECT COUNT(*) FROM contact_cards WHERE id = ? AND local_image_data IS NOT NULL"
        );
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getLocalImage(int $id): ?array
    {
        $stmt = get_pdo()->prepare(
            "SELECT local_image_data, local_image_mime, local_image_filename, updated_at
             FROM contact_cards WHERE id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // ── Write ─────────────────────────────────────────────────────────────

    /** @throws \RuntimeException */
    public function create(array $data, ?array $imageFile = null, ?array $localImageFile = null): int
    {
        $this->validateData($data);
        [$imgData, $imgMime, $imgFilename] = $this->extractImage($imageFile);
        [$locData, $locMime, $locFilename] = $this->extractImage($localImageFile);

        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO contact_cards
                (title, phones, whatsapps, emails, sort_order, active,
                 hours, address, maps_embed, icon_config, show_tutors,
                 image_data, image_mime, image_filename,
                 local_image_data, local_image_mime, local_image_filename)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['title'],
            $this->encodeList($data['phones'] ?? []),
            $this->encodeList($data['whatsapps'] ?? []),
            $this->encodeList($data['emails'] ?? []),
            (int) ($data['sort_order'] ?? $this->count()),
            isset($data['active']) ? (int) $data['active'] : 1,
            trim((string) ($data['hours']      ?? '')) ?: null,
            trim((string) ($data['address']    ?? '')) ?: null,
            trim((string) ($data['maps_embed'] ?? '')) ?: null,
            $this->parseIconConfig($data),
            isset($data['show_tutors']) ? 1 : 0,
            $imgData, $imgMime, $imgFilename,
            $locData, $locMime, $locFilename,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /** @throws \RuntimeException */
    public function update(int $id, array $data, ?array $imageFile = null, ?array $localImageFile = null): void
    {
        $this->validateData($data);

        $sets  = [
            "title = ?", "phones = ?", "whatsapps = ?", "emails = ?", "sort_order = ?", "active = ?",
            "hours = ?", "address = ?", "maps_embed = ?", "icon_config = ?", "show_tutors = ?",
        ];
        $binds = [
            $data['title'],
            $this->encodeList($data['phones'] ?? []),
            $this->encodeList($data['whatsapps'] ?? []),
            $this->encodeList($data['emails'] ?? []),
            (int) ($data['sort_order'] ?? 0),
            isset($data['active']) ? (int) $data['active'] : 1,
            trim((string) ($data['hours']      ?? '')) ?: null,
            trim((string) ($data['address']    ?? '')) ?: null,
            trim((string) ($data['maps_embed'] ?? '')) ?: null,
            $this->parseIconConfig($data),
            isset($data['show_tutors']) ? 1 : 0,
        ];

        if ($imageFile && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            [$imgData, $imgMime, $imgFilename] = $this->extractImage($imageFile);
            $sets[]  = "image_data = ?"; $sets[] = "image_mime = ?"; $sets[] = "image_filename = ?";
            $binds[] = $imgData; $binds[] = $imgMime; $binds[] = $imgFilename;
        }

        if ($localImageFile && ($localImageFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            [$locData, $locMime, $locFilename] = $this->extractImage($localImageFile);
            $sets[]  = "local_image_data = ?"; $sets[] = "local_image_mime = ?"; $sets[] = "local_image_filename = ?";
            $binds[] = $locData; $binds[] = $locMime; $binds[] = $locFilename;
        }

        $binds[] = $id;
        get_pdo()->prepare(
            "UPDATE contact_cards SET " . implode(', ', $sets) . " WHERE id = ?"
        )->execute($binds);
    }

    public function delete(int $id): void
    {
        get_pdo()->prepare("DELETE FROM contact_cards WHERE id = ?")->execute([$id]);
    }

    public function clearLocalImage(int $id): void
    {
        get_pdo()->prepare(
            "UPDATE contact_cards SET local_image_data = NULL, local_image_mime = NULL, local_image_filename = NULL WHERE id = ?"
        )->execute([$id]);
    }

    public function toggle(int $id): void
    {
        get_pdo()->prepare(
            "UPDATE contact_cards SET active = 1 - active WHERE id = ?"
        )->execute([$id]);
    }

    // ── Private ───────────────────────────────────────────────────────────

    private function validateData(array $data): void
    {
        if (trim($data['title'] ?? '') === '') {
            throw new \RuntimeException('Título é obrigatório.');
        }
    }

    private function encodeList(mixed $items): ?string
    {
        $list = array_values(array_filter(
            array_map('trim', is_array($items) ? $items : []),
            fn($v) => $v !== ''
        ));
        return $list ? json_encode($list, JSON_UNESCAPED_UNICODE) : null;
    }

    private function decodeJson(array $row): array
    {
        $row['phones']      = json_decode((string) ($row['phones']      ?? ''), true) ?: [];
        $row['whatsapps']   = json_decode((string) ($row['whatsapps']   ?? ''), true) ?: [];
        $row['emails']      = json_decode((string) ($row['emails']      ?? ''), true) ?: [];
        $row['icon_config'] = json_decode((string) ($row['icon_config'] ?? ''), true) ?: [];
        return $row;
    }

    private function parseIconConfig(array $data): string
    {
        $defaults = [
            'hours'    => ['icon' => 'bi-clock-fill',    'color' => '#6366f1'],
            'phone'    => ['icon' => 'bi-telephone-fill', 'color' => '#1d23b8'],
            'whatsapp' => ['icon' => 'bi-whatsapp',       'color' => '#25d366'],
            'email'    => ['icon' => 'bi-envelope-fill',  'color' => '#fd429f'],
            'address'  => ['icon' => 'bi-geo-alt-fill',   'color' => '#ef4444'],
        ];
        $config = [];
        foreach ($defaults as $key => $def) {
            $icon  = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($data["icon_{$key}"] ?? ''))));
            $color = trim((string) ($data["color_{$key}"] ?? ''));
            $config[$key] = [
                'icon'  => $icon  ?: $def['icon'],
                'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : $def['color'],
            ];
        }
        return json_encode($config, JSON_UNESCAPED_UNICODE);
    }

    private function extractImage(?array $file): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [null, null, null];
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new \RuntimeException('Imagem muito grande. Máximo 5 MB.');
        }
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            throw new \RuntimeException('Formato inválido. Use JPG, PNG, WebP ou GIF.');
        }
        return [file_get_contents($file['tmp_name']), $mime, basename((string) $file['name'])];
    }
}
