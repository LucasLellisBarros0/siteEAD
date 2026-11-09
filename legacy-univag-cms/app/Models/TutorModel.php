<?php

declare(strict_types=1);

namespace App\Models;

final class TutorModel
{
    private const MAX_PHOTO_MB = 5;

    public function ensureSchema(): void
    {
        try {
            get_pdo()->exec("CREATE TABLE IF NOT EXISTS tutors (
                id           INT AUTO_INCREMENT PRIMARY KEY,
                name         VARCHAR(200) NOT NULL,
                email        VARCHAR(200) DEFAULT NULL,
                ava_chat_url VARCHAR(500) DEFAULT NULL,
                schedule     TEXT DEFAULT NULL,
                courses      TEXT DEFAULT NULL,
                modalities   TEXT DEFAULT NULL,
                active       TINYINT(1) NOT NULL DEFAULT 1,
                sort_order   INT NOT NULL DEFAULT 0,
                photo_data   LONGBLOB DEFAULT NULL,
                photo_mime   VARCHAR(50) DEFAULT NULL,
                created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Throwable) {}
    }

    // ── Read ────────────────────────────────────────────────────────────

    public function all(): array
    {
        try {
            return get_pdo()->query(
                "SELECT id, name, email, ava_chat_url, schedule, courses, modalities,
                        active, sort_order, photo_mime, created_at
                 FROM tutors ORDER BY sort_order ASC, name ASC"
            )->fetchAll() ?: [];
        } catch (\Throwable) { return []; }
    }

    public function allActive(): array
    {
        try {
            return get_pdo()->query(
                "SELECT id, name, email, ava_chat_url, schedule, courses, modalities, photo_mime
                 FROM tutors WHERE active = 1 ORDER BY sort_order ASC, name ASC"
            )->fetchAll() ?: [];
        } catch (\Throwable) { return []; }
    }

    public function getById(int $id): ?array
    {
        try {
            $stmt = get_pdo()->prepare(
                "SELECT id, name, email, ava_chat_url, schedule, courses, modalities,
                        active, sort_order, photo_mime
                 FROM tutors WHERE id = ?"
            );
            $stmt->execute([$id]);
            return $stmt->fetch() ?: null;
        } catch (\Throwable) { return null; }
    }

    public function hasPhoto(int $id): bool
    {
        try {
            $stmt = get_pdo()->prepare(
                "SELECT COUNT(*) FROM tutors WHERE id = ? AND photo_data IS NOT NULL"
            );
            $stmt->execute([$id]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable) { return false; }
    }

    public function getPhoto(int $id): ?array
    {
        try {
            $stmt = get_pdo()->prepare(
                "SELECT photo_data, photo_mime FROM tutors WHERE id = ? AND photo_data IS NOT NULL"
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            return $row ? ['data' => $row['photo_data'], 'mime' => $row['photo_mime']] : null;
        } catch (\Throwable) { return null; }
    }

    // ── Write ───────────────────────────────────────────────────────────

    public function create(array $post, ?array $photoFile): void
    {
        $this->ensureSchema();
        $name    = trim((string)($post['name'] ?? ''));
        if ($name === '') throw new \RuntimeException('Nome é obrigatório.');

        [$pd, $pm] = $this->extractPhoto($photoFile);

        get_pdo()->prepare(
            "INSERT INTO tutors
             (name, email, ava_chat_url, schedule, courses, modalities, active, sort_order, photo_data, photo_mime)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $name,
            trim((string)($post['email']       ?? '')) ?: null,
            trim((string)($post['ava_chat_url'] ?? '')) ?: null,
            trim((string)($post['schedule']     ?? '')) ?: null,
            $this->tagsJson((string)($post['courses']    ?? '')),
            $this->tagsJson((string)($post['modalities'] ?? '')),
            (int)(bool)($post['active']     ?? 0),
            (int)($post['sort_order'] ?? 0),
            $pd, $pm,
        ]);
    }

    public function update(int $id, array $post, ?array $photoFile): void
    {
        $name = trim((string)($post['name'] ?? ''));
        if ($name === '') throw new \RuntimeException('Nome é obrigatório.');

        [$pd, $pm] = $this->extractPhoto($photoFile);

        $base = [
            trim((string)($post['email']       ?? '')) ?: null,
            trim((string)($post['ava_chat_url'] ?? '')) ?: null,
            trim((string)($post['schedule']     ?? '')) ?: null,
            $this->tagsJson((string)($post['courses']    ?? '')),
            $this->tagsJson((string)($post['modalities'] ?? '')),
            (int)(bool)($post['active']     ?? 0),
            (int)($post['sort_order'] ?? 0),
        ];

        if ($pd !== null) {
            get_pdo()->prepare(
                "UPDATE tutors SET name=?, email=?, ava_chat_url=?, schedule=?, courses=?,
                 modalities=?, active=?, sort_order=?, photo_data=?, photo_mime=?, updated_at=NOW()
                 WHERE id=?"
            )->execute(array_merge([$name], $base, [$pd, $pm, $id]));
        } else {
            get_pdo()->prepare(
                "UPDATE tutors SET name=?, email=?, ava_chat_url=?, schedule=?, courses=?,
                 modalities=?, active=?, sort_order=?, updated_at=NOW()
                 WHERE id=?"
            )->execute(array_merge([$name], $base, [$id]));
        }
    }

    public function deletePhoto(int $id): void
    {
        get_pdo()->prepare(
            "UPDATE tutors SET photo_data = NULL, photo_mime = NULL WHERE id = ?"
        )->execute([$id]);
    }

    public function toggle(int $id): void
    {
        get_pdo()->prepare("UPDATE tutors SET active = 1 - active WHERE id = ?")->execute([$id]);
    }

    public function delete(int $id): void
    {
        get_pdo()->prepare("DELETE FROM tutors WHERE id = ?")->execute([$id]);
    }

    // ── Private ─────────────────────────────────────────────────────────

    private function tagsJson(string $raw): string
    {
        $items = array_values(array_filter(array_map('trim', explode("\n", $raw))));
        return json_encode($items, JSON_UNESCAPED_UNICODE) ?: '[]';
    }

    private function extractPhoto(?array $file): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [null, null];
        }
        $max = self::MAX_PHOTO_MB * 1024 * 1024;
        if ($file['size'] > $max) {
            throw new \RuntimeException('Foto muito grande (máx ' . self::MAX_PHOTO_MB . ' MB).');
        }
        $mime = (string)($file['type'] ?? '');
        if (!str_starts_with($mime, 'image/')) {
            throw new \RuntimeException('O arquivo deve ser uma imagem.');
        }
        return [file_get_contents((string)$file['tmp_name']), $mime];
    }
}
