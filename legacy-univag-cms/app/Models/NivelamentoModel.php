<?php
declare(strict_types=1);
namespace App\Models;

final class NivelamentoModel
{
    private function pdo(): \PDO { return get_pdo(); }

    public function ensureSchema(): void
    {
        $this->pdo()->exec("
            CREATE TABLE IF NOT EXISTS nivelamento (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL DEFAULT '',
                carga_horaria VARCHAR(100) NOT NULL DEFAULT '',
                ementa TEXT NOT NULL,
                instructor_name VARCHAR(255) NOT NULL DEFAULT '',
                instructor_email VARCHAR(255) NOT NULL DEFAULT '',
                registration_start DATE DEFAULT NULL,
                registration_end DATE DEFAULT NULL,
                classes_start DATE DEFAULT NULL,
                cover_data LONGBLOB DEFAULT NULL,
                cover_mime VARCHAR(100) DEFAULT NULL,
                cover_filename VARCHAR(255) DEFAULT NULL,
                certificate_data LONGBLOB DEFAULT NULL,
                certificate_mime VARCHAR(100) DEFAULT NULL,
                certificate_filename VARCHAR(255) DEFAULT NULL,
                instructor_photo_data LONGBLOB DEFAULT NULL,
                instructor_photo_mime VARCHAR(100) DEFAULT NULL,
                instructor_photo_filename VARCHAR(255) DEFAULT NULL,
                edital_data LONGBLOB DEFAULT NULL,
                edital_mime VARCHAR(100) DEFAULT NULL,
                edital_filename VARCHAR(255) DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        foreach ([
            "ALTER TABLE nivelamento ADD COLUMN registration_start DATE DEFAULT NULL",
            "ALTER TABLE nivelamento ADD COLUMN registration_end DATE DEFAULT NULL",
            "ALTER TABLE nivelamento ADD COLUMN classes_start DATE DEFAULT NULL",
            "ALTER TABLE nivelamento ADD COLUMN enrollment_url VARCHAR(500) DEFAULT NULL",
        ] as $sql) {
            try { $this->pdo()->exec($sql); } catch (\Throwable) {}
        }
    }

    public function allActive(): array
    {
        try {
            return $this->pdo()
                ->query("SELECT id, title, carga_horaria, ementa, instructor_name, instructor_email,
                    registration_start, registration_end, classes_start, enrollment_url,
                    (cover_data IS NOT NULL) AS has_cover,
                    (certificate_data IS NOT NULL) AS has_certificate,
                    (instructor_photo_data IS NOT NULL) AS has_instructor,
                    (edital_data IS NOT NULL) AS has_edital
                FROM nivelamento WHERE active = 1 ORDER BY sort_order ASC, id ASC")
                ->fetchAll();
        } catch (\Throwable) { return []; }
    }

    public function all(): array
    {
        try {
            return $this->pdo()
                ->query("SELECT id, title, carga_horaria, instructor_name, sort_order, active,
                    registration_start, registration_end, classes_start,
                    (cover_data IS NOT NULL) AS has_cover,
                    (certificate_data IS NOT NULL) AS has_certificate,
                    (instructor_photo_data IS NOT NULL) AS has_instructor,
                    (edital_data IS NOT NULL) AS has_edital
                FROM nivelamento ORDER BY sort_order ASC, id ASC")
                ->fetchAll();
        } catch (\Throwable) { return []; }
    }

    public function getById(int $id): ?array
    {
        try {
            $st = $this->pdo()->prepare(
                "SELECT id, title, carga_horaria, ementa, instructor_name, instructor_email,
                    registration_start, registration_end, classes_start, enrollment_url,
                    sort_order, active,
                    cover_mime, cover_filename,
                    certificate_mime, certificate_filename,
                    instructor_photo_mime, instructor_photo_filename,
                    edital_mime, edital_filename,
                    (cover_data IS NOT NULL) AS has_cover,
                    (certificate_data IS NOT NULL) AS has_certificate,
                    (instructor_photo_data IS NOT NULL) AS has_instructor,
                    (edital_data IS NOT NULL) AS has_edital
                FROM nivelamento WHERE id = ?"
            );
            $st->execute([$id]);
            return $st->fetch() ?: null;
        } catch (\Throwable) { return null; }
    }

    public function getFile(int $id, string $type): ?array
    {
        $col = $this->colName($type);
        if (!$col) return null;
        try {
            $st = $this->pdo()->prepare(
                "SELECT {$col}_data AS data, {$col}_mime AS mime, {$col}_filename AS filename
                FROM nivelamento WHERE id = ?"
            );
            $st->execute([$id]);
            return $st->fetch() ?: null;
        } catch (\Throwable) { return null; }
    }

    public function create(array $data, ?array $cover, ?array $cert, ?array $photo, ?array $edital): int
    {
        $this->ensureSchema();
        [$cD, $cM, $cF]     = $this->extractFile($cover,  'image');
        [$cerD, $cerM, $cerF] = $this->extractFile($cert,  'image');
        [$pD, $pM, $pF]     = $this->extractFile($photo,  'image');
        [$eD, $eM, $eF]     = $this->extractFile($edital, 'pdf');
        $st = $this->pdo()->prepare(
            "INSERT INTO nivelamento
                (title, carga_horaria, ementa, instructor_name, instructor_email,
                 registration_start, registration_end, classes_start, enrollment_url, sort_order,
                 cover_data, cover_mime, cover_filename,
                 certificate_data, certificate_mime, certificate_filename,
                 instructor_photo_data, instructor_photo_mime, instructor_photo_filename,
                 edital_data, edital_mime, edital_filename)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $st->execute([
            trim($data['title'] ?? ''), trim($data['carga_horaria'] ?? ''),
            trim($data['ementa'] ?? ''), trim($data['instructor_name'] ?? ''),
            trim($data['instructor_email'] ?? ''),
            $data['registration_start'] ?: null, $data['registration_end'] ?: null,
            $data['classes_start'] ?: null, trim($data['enrollment_url'] ?? '') ?: null,
            (int)($data['sort_order'] ?? 0),
            $cD, $cM, $cF, $cerD, $cerM, $cerF, $pD, $pM, $pF, $eD, $eM, $eF,
        ]);
        return (int)$this->pdo()->lastInsertId();
    }

    public function update(int $id, array $data, ?array $cover, ?array $cert, ?array $photo, ?array $edital): void
    {
        $sets   = ['title=?', 'carga_horaria=?', 'ementa=?', 'instructor_name=?', 'instructor_email=?',
                   'registration_start=?', 'registration_end=?', 'classes_start=?', 'enrollment_url=?',
                   'sort_order=?', 'active=?'];
        $params = [
            trim($data['title'] ?? ''), trim($data['carga_horaria'] ?? ''),
            trim($data['ementa'] ?? ''), trim($data['instructor_name'] ?? ''),
            trim($data['instructor_email'] ?? ''),
            $data['registration_start'] ?: null, $data['registration_end'] ?: null,
            $data['classes_start'] ?: null, trim($data['enrollment_url'] ?? '') ?: null,
            (int)($data['sort_order'] ?? 0),
            isset($data['active']) ? 1 : 0,
        ];
        foreach ([
            ['cover',            $cover,  'image'],
            ['certificate',      $cert,   'image'],
            ['instructor_photo', $photo,  'image'],
            ['edital',           $edital, 'pdf'],
        ] as [$col, $file, $ftype]) {
            [$d, $m, $f] = $this->extractFile($file, $ftype);
            if ($d !== null) {
                $sets[] = "{$col}_data=?";
                $sets[] = "{$col}_mime=?";
                $sets[] = "{$col}_filename=?";
                array_push($params, $d, $m, $f);
            }
        }
        $params[] = $id;
        $this->pdo()
            ->prepare("UPDATE nivelamento SET " . implode(', ', $sets) . " WHERE id=?")
            ->execute($params);
    }

    public function deleteFile(int $id, string $type): void
    {
        $col = $this->colName($type);
        if (!$col) return;
        $this->pdo()
            ->prepare("UPDATE nivelamento SET {$col}_data=NULL, {$col}_mime=NULL, {$col}_filename=NULL WHERE id=?")
            ->execute([$id]);
    }

    public function delete(int $id): void
    {
        $this->pdo()->prepare("DELETE FROM nivelamento WHERE id=?")->execute([$id]);
    }

    public function toggle(int $id): void
    {
        $this->pdo()->prepare("UPDATE nivelamento SET active = 1 - active WHERE id=?")->execute([$id]);
    }

    private function colName(string $type): ?string
    {
        return match($type) {
            'cover'       => 'cover',
            'certificate' => 'certificate',
            'instructor'  => 'instructor_photo',
            'edital'      => 'edital',
            default       => null,
        };
    }

    private function extractFile(?array $file, string $ftype): array
    {
        if (!$file || empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [null, null, null];
        }
        $mime    = (string)mime_content_type($file['tmp_name']);
        $allowed = $ftype === 'pdf'
            ? ['application/pdf']
            : ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mime, $allowed, true)) return [null, null, null];
        if ($file['size'] > 5 * 1024 * 1024) return [null, null, null];
        return [file_get_contents($file['tmp_name']), $mime, basename($file['name'])];
    }
}
