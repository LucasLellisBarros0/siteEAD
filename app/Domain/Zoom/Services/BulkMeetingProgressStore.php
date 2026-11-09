<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Per-batch progress rows for the bulk meeting creation job, keyed by the
 * Laravel queue batch id. Replaces the in-memory `_jobs` dict from the
 * legacy jobs.py — backed by the cache store so it survives across queue
 * worker processes/restarts, unlike the original.
 */
class BulkMeetingProgressStore
{
    private const TTL_SECONDS = 86400;

    public function seed(string $batchId, array $rows): void
    {
        Cache::put($this->key($batchId), $rows, self::TTL_SECONDS);
    }

    public function rows(string $batchId): array
    {
        return Cache::get($this->key($batchId), []);
    }

    /**
     * Upserts a row. $changes should include the row's own base data (not just
     * the delta) so this is safe even if it runs before {@see seed()} — queue
     * jobs may start processing before the dispatcher finishes seeding.
     */
    public function updateRow(string $batchId, int $rowIndex, array $changes): void
    {
        Cache::lock($this->key($batchId) . ':lock', 10)->block(5, function () use ($batchId, $rowIndex, $changes) {
            $rows = $this->rows($batchId);
            $rows[$rowIndex] = array_merge($rows[$rowIndex] ?? [], $changes);
            Cache::put($this->key($batchId), $rows, self::TTL_SECONDS);
        });
    }

    public function storeResultFile(string $batchId, string $xlsxContents): void
    {
        Cache::put($this->resultKey($batchId), $xlsxContents, self::TTL_SECONDS);
    }

    public function resultFile(string $batchId): ?string
    {
        return Cache::get($this->resultKey($batchId));
    }

    private function key(string $batchId): string
    {
        return "zoom:bulk:{$batchId}:rows";
    }

    private function resultKey(string $batchId): string
    {
        return "zoom:bulk:{$batchId}:result";
    }
}
