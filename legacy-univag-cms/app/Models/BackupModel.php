<?php

declare(strict_types=1);

namespace App\Models;

final class BackupModel
{
    private const VERSION = '1.4';

    // Tables exported (FK-safe order for restore)
    private const TABLES = [
        'content_store',       // banners, páginas web, links header/footer, configs
        'manual_categories',
        'manual_page_config',
        'manuals',
        'manual_videos',
        'site_images',         // favicon, logo_nav, logo_footer, slides sobre, hero…
        'modalities',
        'news',
        'calendar_categories',
        'academic_calendar',
        'contact_cards',
        'faq_categories',
        'faqs',
        'nivelamento',
        'cms_users',
    ];

    // Blob columns per table: fileType => [data_col, mime_col, name_col]
    private const BLOBS = [
        'manuals' => [
            'image' => ['image_data', 'image_mime', 'image_filename'],
            'pdf'   => ['pdf_data',   'pdf_mime',   'pdf_filename'],
        ],
        'modalities' => [
            'image' => ['image_data', 'image_mime', 'image_filename'],
        ],
        'news' => [
            'image' => ['image_data', 'image_mime', 'image_filename'],
        ],
        'site_images' => [
            'image' => ['image_data', 'image_mime', 'image_filename'],
        ],
        'contact_cards' => [
            'image'       => ['image_data',       'image_mime',       'image_filename'],
            'local_image' => ['local_image_data', 'local_image_mime', 'local_image_filename'],
        ],
        'nivelamento' => [
            'cover'      => ['cover_data',           'cover_mime',           'cover_filename'],
            'cert'       => ['certificate_data',      'certificate_mime',     'certificate_filename'],
            'instructor' => ['instructor_photo_data', 'instructor_photo_mime','instructor_photo_filename'],
            'edital'     => ['edital_data',           'edital_mime',         'edital_filename'],
        ],
        'cms_users' => [
            'avatar' => ['avatar_data', 'avatar_mime', null],
        ],
    ];

    private const MIME_EXT = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'image/gif'       => 'gif',
        'application/pdf' => 'pdf',
    ];

    // Legacy column names from older backups → current column names
    // Keeps restore compatible with backups created before schema migrations
    private const LEGACY_COLUMNS = [
        'contact_cards' => [
            'phone'    => 'phones',
            'whatsapp' => 'whatsapps',
            'email'    => 'emails',
        ],
    ];

    // ── Export ───────────────────────────────────────────────────────────────

    /** Creates a ZIP file and returns its temp path. Caller must unlink() it. */
    public function export(): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'univag_bak_') . '.zip';
        $zip     = new \ZipArchive();

        if ($zip->open($tmpFile, \ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Não foi possível criar o arquivo ZIP temporário.');
        }

        $pdo    = get_pdo();
        $prefix = 'univag_backup_' . date('Y-m-d_H-i-s') . '/';

        $zip->addFromString($prefix . 'manifest.json', json_encode([
            'version'    => self::VERSION,
            'created_at' => date('Y-m-d H:i:s'),
            'tables'     => self::TABLES,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        foreach (self::TABLES as $table) {
            $this->exportTable($zip, $pdo, $table, $prefix);
        }

        $this->exportFilesystem($zip, $prefix);

        $zip->close();
        return $tmpFile;
    }

    private function exportTable(\ZipArchive $zip, \PDO $pdo, string $table, string $prefix): void
    {
        $blobs    = self::BLOBS[$table] ?? [];
        $blobCols = array_column(array_values($blobs), 0); // data columns

        $rows    = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
        $jsonRows = [];

        foreach ($rows as $row) {
            // Row key for filenames (image_key for site_images, id otherwise)
            $rowKey = $row['image_key'] ?? $row['id'] ?? 'row';

            $jsonRow = [];
            foreach ($row as $col => $val) {
                if (!in_array($col, $blobCols, true)) {
                    $jsonRow[$col] = $val;
                    continue;
                }

                // Find which file type owns this data column
                $fileType = null;
                foreach ($blobs as $ft => [$dataCol]) {
                    if ($dataCol === $col) { $fileType = $ft; break; }
                }

                if ($val !== null && $fileType !== null) {
                    [, $mimeCol] = $blobs[$fileType];
                    $mime = $row[$mimeCol] ?? 'application/octet-stream';
                    $ext  = self::MIME_EXT[$mime] ?? 'bin';

                    $fileName = $table === 'site_images'
                        ? "{$rowKey}.{$ext}"
                        : "{$rowKey}_{$fileType}.{$ext}";

                    $zip->addFromString($prefix . $table . '/' . $fileName, $val);
                    $jsonRow[$col] = '__file__:' . $fileName;
                } else {
                    $jsonRow[$col] = null;
                }
            }

            $jsonRows[] = $jsonRow;
        }

        $json = json_encode($jsonRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            throw new \RuntimeException("Falha ao serializar tabela '{$table}': " . json_last_error_msg());
        }
        $zip->addFromString($prefix . $table . '.json', $json);
    }

    // ── Import ───────────────────────────────────────────────────────────────

    /**
     * Restores from a ZIP file.
     * @throws \RuntimeException on invalid file or DB error
     * @return array<string,int> table => rows restored
     */
    public function import(string $zipPath, bool $includeUsers = true): array
    {
        $zip = $this->openZip($zipPath);

        // Detect prefix (first path component)
        $first  = $zip->getNameIndex(0);
        $prefix = str_contains($first, '/') ? substr($first, 0, strpos($first, '/') + 1) : '';

        $manifestJson = $zip->getFromName($prefix . 'manifest.json');
        if ($manifestJson === false) {
            throw new \RuntimeException('Backup inválido: manifest.json não encontrado.');
        }

        $manifest = json_decode($manifestJson, true);
        if (($manifest['version'] ?? '') < '1.0') {
            throw new \RuntimeException('Versão de backup incompatível.');
        }

        $pdo     = get_pdo();
        $summary = [];

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($manifest['tables'] as $table) {
                if (!$includeUsers && $table === 'cms_users') {
                    continue;
                }

                $jsonData = $zip->getFromName($prefix . $table . '.json');
                if ($jsonData === false) { $summary[$table] = 0; continue; }

                $rows = json_decode($jsonData, true) ?? [];
                $summary[$table] = $this->importTable($zip, $pdo, $table, $rows, $prefix);
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        $this->importFilesystem($zip, $prefix);

        $zip->close();

        audit_log('backup_restored', 'warning', null,
            'Restore de backup importado: ' . implode(', ', array_map(
                fn($t, $c) => "{$t}({$c})", array_keys($summary), $summary
            ))
        );

        return $summary;
    }

    private function importTable(\ZipArchive $zip, \PDO $pdo, string $table, array $rows, string $prefix): int
    {
        if (empty($rows)) {
            $pdo->exec("TRUNCATE TABLE `{$table}`");
            return 0;
        }

        $blobs     = self::BLOBS[$table] ?? [];
        $legacyMap = self::LEGACY_COLUMNS[$table] ?? [];

        // Resolve __file__ references back to binary + remap legacy column names
        $resolved = [];
        foreach ($rows as $row) {
            foreach ($blobs as [$dataCol]) {
                if (isset($row[$dataCol]) && is_string($row[$dataCol]) && str_starts_with($row[$dataCol], '__file__:')) {
                    $fileName = substr($row[$dataCol], 9);
                    $binary   = $zip->getFromName($prefix . $table . '/' . $fileName);
                    $row[$dataCol] = $binary !== false ? $binary : null;
                }
            }

            // Remap legacy column names from older backups
            if ($legacyMap) {
                foreach ($legacyMap as $oldCol => $newCol) {
                    if (array_key_exists($oldCol, $row) && !array_key_exists($newCol, $row)) {
                        $row[$newCol] = $row[$oldCol];
                        unset($row[$oldCol]);
                    }
                }
            }

            $resolved[] = $row;
        }

        // Drop columns that don't exist in the current table schema
        $dbCols = $pdo->query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}'"
        )->fetchAll(\PDO::FETCH_COLUMN);
        $dbColsFlip = array_flip($dbCols);

        $pdo->exec("TRUNCATE TABLE `{$table}`");

        $count = 0;
        foreach ($resolved as $row) {
            // Filter out any columns that no longer exist in the schema
            $row = array_filter($row, fn($col) => isset($dbColsFlip[$col]), ARRAY_FILTER_USE_KEY);
            if (empty($row)) continue;

            $cols         = array_keys($row);
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $colList      = implode('`, `', $cols);

            $pdo->prepare("INSERT INTO `{$table}` (`{$colList}`) VALUES ({$placeholders})")
                ->execute(array_values($row));
            $count++;
        }

        return $count;
    }

    // ── Filesystem export/import (media/ — banner slides, TinyMCE images, etc.) ──

    private function exportFilesystem(\ZipArchive $zip, string $prefix): void
    {
        $mediaPath = defined('MEDIA_PATH') ? MEDIA_PATH : (BASE_PATH . '/media');
        if (!is_dir($mediaPath)) return;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($mediaPath, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) continue;
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($mediaPath) + 1));
            $zip->addFile($file->getPathname(), $prefix . '_files/media/' . $relative);
        }
    }

    private function importFilesystem(\ZipArchive $zip, string $prefix): void
    {
        $mediaPath = defined('MEDIA_PATH') ? MEDIA_PATH : (BASE_PATH . '/media');
        if (!is_dir($mediaPath)) return;

        $fsPrefix = $prefix . '_files/media/';

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (!str_starts_with($name, $fsPrefix)) continue;

            $relative = substr($name, strlen($fsPrefix));
            if ($relative === '' || str_ends_with($relative, '/')) continue;

            $target = $mediaPath . '/' . $relative;
            $dir    = dirname($target);
            if (!is_dir($dir)) mkdir($dir, 0755, true);

            $content = $zip->getFromIndex($i);
            if ($content !== false) {
                file_put_contents($target, $content);
            }
        }
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function openZip(string $zipPath): \ZipArchive
    {
        if (!file_exists($zipPath) || !is_readable($zipPath)) {
            throw new \RuntimeException('Arquivo de upload não encontrado ou sem permissão de leitura.');
        }

        $size = filesize($zipPath);
        if ($size === false || $size === 0) {
            throw new \RuntimeException('Arquivo enviado está vazio (0 bytes). Verifique o limite de upload do servidor.');
        }

        $zip    = new \ZipArchive();
        $result = $zip->open($zipPath);

        if ($result !== true) {
            $codes = [
                \ZipArchive::ER_NOZIP  => 'não é um arquivo ZIP válido',
                \ZipArchive::ER_INCONS => 'ZIP inconsistente ou corrompido',
                \ZipArchive::ER_OPEN   => 'não foi possível abrir o arquivo',
                \ZipArchive::ER_READ   => 'erro de leitura',
                \ZipArchive::ER_NOENT  => 'arquivo não encontrado',
                \ZipArchive::ER_MEMORY => 'memória insuficiente',
            ];
            $reason = $codes[$result] ?? "código de erro {$result}";
            throw new \RuntimeException("Arquivo ZIP inválido ou corrompido ({$reason}). Tamanho recebido: " . number_format($size) . ' bytes.');
        }

        return $zip;
    }

    /** Returns info about a ZIP without fully importing it. */
    public function inspect(string $zipPath): array
    {
        $zip = $this->openZip($zipPath);

        $first  = $zip->getNameIndex(0);
        $prefix = str_contains($first, '/') ? substr($first, 0, strpos($first, '/') + 1) : '';

        $manifestJson = $zip->getFromName($prefix . 'manifest.json');
        $zip->close();

        if ($manifestJson === false) {
            throw new \RuntimeException('Backup inválido: manifest.json não encontrado.');
        }

        return json_decode($manifestJson, true) ?? [];
    }
}
