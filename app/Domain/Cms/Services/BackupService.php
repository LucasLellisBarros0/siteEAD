<?php

declare(strict_types=1);

namespace App\Domain\Cms\Services;

use App\Domain\Cms\Repositories\EloquentSiteContentRepository;
use App\Domain\Cms\Support\NamedImage;
use App\Models\SiteImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Port of the legacy BackupModel to the new schema: every CMS/Zoom table is
 * dumped as JSON and every file on the public disk (images/PDFs that used to
 * be BLOBs) is copied under `_files/public/`. Restore replaces the tables'
 * contents inside a transaction, then writes the files back.
 *
 * Format version 2.x only. Backups from the legacy PHP CMS (1.x, BLOB-based)
 * are rejected with a pointer to `php artisan legacy:import`, which is the
 * supported path for legacy data.
 */
final class BackupService
{
    public const VERSION = '2.0';

    /** FK-safe insert order (parents first). */
    public const TABLES = [
        'site_settings',
        'site_images',
        'manual_categories',
        'manual_page_configs',
        'manuals',
        'manual_videos',
        'modalities',
        'news',
        'calendar_categories',
        'calendar_events',
        'contact_cards',
        'faq_categories',
        'faqs',
        'nivelamento',
        'tutors',
        'meetings',
        'alternative_hosts',
        'users',
    ];

    private const FILES_DIR = '_files/public/';

    /** Builds the ZIP and returns its temp path. Caller deletes it. */
    public function export(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'univag_bak_');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar o arquivo ZIP temporário.');
        }

        $zip->addFromString('manifest.json', $this->json([
            'version' => self::VERSION,
            'app' => 'univag-ead-laravel',
            'created_at' => now()->toDateTimeString(),
            'tables' => self::TABLES,
        ]));

        foreach (self::TABLES as $table) {
            $rows = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
            $zip->addFromString("tables/{$table}.json", $this->json($rows));
        }

        $disk = Storage::disk('public');
        foreach ($disk->allFiles() as $file) {
            if (str_starts_with(basename($file), '.')) {
                continue; // .gitignore etc.
            }
            $zip->addFile($disk->path($file), self::FILES_DIR . $file);
        }

        $zip->close();

        return $path;
    }

    /** @return array<string, mixed> the manifest, validated */
    public function inspect(string $zipPath): array
    {
        $zip = $this->open($zipPath);
        $manifest = $this->manifest($zip);
        $zip->close();

        return $manifest;
    }

    /**
     * @return array{manifest: array<string, mixed>, tables: array<string, int>, files: int}
     */
    public function import(string $zipPath, bool $includeUsers = false): array
    {
        $zip = $this->open($zipPath);
        $manifest = $this->manifest($zip);

        $tables = array_values(array_filter(
            $manifest['tables'],
            fn ($t) => in_array($t, self::TABLES, true) && ($includeUsers || $t !== 'users'),
        ));

        // Read + decode everything before touching the DB, so a corrupt
        // table file aborts the restore without a half-wiped database.
        $data = [];
        foreach ($tables as $table) {
            $json = $zip->getFromName("tables/{$table}.json");
            if ($json === false) {
                continue; // table absent from this backup: leave it as is
            }
            $rows = json_decode($json, true);
            if (!is_array($rows)) {
                throw new RuntimeException("Backup corrompido: tables/{$table}.json não é um JSON válido.");
            }
            $data[$table] = $rows;
        }

        $imageKeysBefore = SiteImage::query()->pluck('image_key')->all();

        $summary = [];
        Schema::withoutForeignKeyConstraints(function () use ($data, &$summary) {
            DB::transaction(function () use ($data, &$summary) {
                // Children first on delete, parents first on insert.
                foreach (array_reverse(array_keys($data)) as $table) {
                    DB::table($table)->delete();
                }
                foreach ($data as $table => $rows) {
                    $summary[$table] = $this->insertRows($table, $rows);
                }
            });
        });

        $files = $this->restoreFiles($zip);
        $zip->close();

        $this->flushCaches($imageKeysBefore);

        return ['manifest' => $manifest, 'tables' => $summary, 'files' => $files];
    }

    private function insertRows(string $table, array $rows): int
    {
        $columns = array_flip(Schema::getColumnListing($table));
        $clean = [];
        foreach ($rows as $row) {
            // Columns added/removed since the backup was taken are tolerated.
            $row = array_intersect_key((array) $row, $columns);
            if ($row !== []) {
                $clean[] = $row;
            }
        }

        foreach (array_chunk($clean, 200) as $chunk) {
            DB::table($table)->insert($chunk);
        }

        return count($clean);
    }

    private function restoreFiles(ZipArchive $zip): int
    {
        $disk = Storage::disk('public');
        $count = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (!str_starts_with($name, self::FILES_DIR) || str_ends_with($name, '/')) {
                continue;
            }

            $relative = substr($name, strlen(self::FILES_DIR));
            // Zip-slip guard: never write outside the public disk.
            if ($relative === '' || str_contains($relative, '..') || str_starts_with($relative, '/') || str_contains($relative, '\\') || str_contains($relative, ':')) {
                continue;
            }

            $stream = $zip->getStream($name);
            if ($stream === false) {
                continue;
            }
            $disk->writeStream($relative, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            $count++;
        }

        return $count;
    }

    /** Only the CMS caches — never a full flush (Zoom progress/locks live in the same store). */
    private function flushCaches(array $imageKeysBefore): void
    {
        $keys = array_unique([...$imageKeysBefore, ...SiteImage::query()->pluck('image_key')->all()]);
        foreach ($keys as $key) {
            NamedImage::forget((string) $key);
        }
        Cache::forget(EloquentSiteContentRepository::CACHE_KEY);
        foreach ([CustomCodeService::HEAD, CustomCodeService::BODY, CustomCodeService::SCSS, 'css'] as $key) {
            Cache::forget("custom-code:{$key}");
        }
    }

    private function open(string $zipPath): ZipArchive
    {
        if (!is_file($zipPath) || filesize($zipPath) === 0) {
            throw new RuntimeException('Arquivo enviado está vazio ou não foi recebido.');
        }

        $zip = new ZipArchive();
        $result = $zip->open($zipPath, ZipArchive::RDONLY);
        if ($result !== true) {
            throw new RuntimeException("Arquivo ZIP inválido ou corrompido (código {$result}).");
        }

        return $zip;
    }

    /** @return array<string, mixed> */
    private function manifest(ZipArchive $zip): array
    {
        $json = $zip->getFromName('manifest.json');
        if ($json === false) {
            // Legacy backups wrap everything in a "univag_backup_<date>/" folder.
            $first = (string) $zip->getNameIndex(0);
            if (str_contains($first, '/') && $zip->getFromName(strtok($first, '/') . '/manifest.json') !== false) {
                throw new RuntimeException('Este é um backup do CMS antigo (formato 1.x, com imagens em BLOB) e não pode ser restaurado aqui. Para trazer dados do sistema antigo use "php artisan legacy:import".');
            }
            throw new RuntimeException('Backup inválido: manifest.json não encontrado.');
        }

        $manifest = json_decode($json, true);
        if (!is_array($manifest) || !isset($manifest['version'], $manifest['tables']) || !is_array($manifest['tables'])) {
            throw new RuntimeException('Backup inválido: manifest.json malformado.');
        }
        if (version_compare((string) $manifest['version'], '2.0', '<') || version_compare((string) $manifest['version'], '3.0', '>=')) {
            throw new RuntimeException("Versão de backup incompatível ({$manifest['version']}).");
        }

        return $manifest;
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }
}
