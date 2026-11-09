<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Actions;

use App\Domain\Zoom\Jobs\CreateZoomMeetingJob;
use App\Domain\Zoom\Services\BulkMeetingProgressStore;
use App\Domain\Zoom\Services\MeetingSheetWriter;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;

/**
 * Turns the rows parsed by MeetingSheetReader into a trackable queue batch.
 * Equivalent to jobs.py::create_job() + start_job_async(), but durable
 * (Bus::batch() persists in `job_batches`) instead of an in-memory thread.
 */
class DispatchBulkMeetingCreation
{
    /** Gap between Zoom API calls, mirrors jobs.py's _PAUSA_ENTRE_CHAMADAS (0.35s) spread over queued jobs. */
    private const DELAY_BETWEEN_ROWS_SECONDS = 1;

    public function __construct(
        private readonly BulkMeetingProgressStore $progress,
        private readonly MeetingSheetWriter $writer,
    ) {
    }

    public function execute(array $meetings): Batch
    {
        $rows = array_map(static fn (array $m) => [
            'row' => $m['row'],
            'email' => $m['email'],
            'topico' => $m['topico'],
            'curso' => $m['curso'] ?? '',
            'professor' => $m['professor'] ?? '',
            'recorrente' => $m['recorrente'],
            'anfitrioes' => $m['anfitrioes'] ?? [],
            'status' => 'pendente',
            'mensagem' => '',
            'join_url' => '',
            'meeting_id' => '',
        ], $meetings);

        $jobs = [];
        foreach ($rows as $index => $row) {
            $jobs[] = (new CreateZoomMeetingJob($index, $row))->delay(now()->addSeconds($index * self::DELAY_BETWEEN_ROWS_SECONDS));
        }

        $batch = Bus::batch($jobs)
            ->name('zoom-bulk-create')
            ->finally(function (Batch $batch) {
                $finalRows = $this->progress->rows($batch->id);
                $this->progress->storeResultFile($batch->id, $this->writer->buildResult($finalRows));
            })
            ->dispatch();

        $this->progress->seed($batch->id, $rows);

        return $batch;
    }
}
