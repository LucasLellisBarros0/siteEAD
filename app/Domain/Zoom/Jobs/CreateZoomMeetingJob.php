<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Jobs;

use App\Domain\Zoom\Exceptions\ZoomApiException;
use App\Domain\Zoom\Repositories\MeetingRepositoryInterface;
use App\Domain\Zoom\Services\BulkMeetingProgressStore;
use App\Domain\Zoom\Services\ZoomClient;
use App\Domain\Zoom\Support\ZoomAgenda;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * One row of the bulk-creation spreadsheet. Dispatched as part of a
 * Bus::batch() so progress is trackable and durable — replaces the
 * sequential thread loop in the legacy jobs.py::run_job().
 */
class CreateZoomMeetingJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(
        public readonly int $rowIndex,
        public readonly array $row,
    ) {
    }

    public function handle(ZoomClient $zoomClient, MeetingRepositoryInterface $meetings, BulkMeetingProgressStore $progress): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $batchId = $this->batch()->id;
        $progress->updateRow($batchId, $this->rowIndex, array_merge($this->row, ['status' => 'processando']));

        try {
            if ($this->row['email'] === '' || $this->row['topico'] === '') {
                throw new ZoomApiException('Linha sem E-mail ou Reunião Zoom preenchida.');
            }

            $data = $zoomClient->createMeeting(
                userEmail: $this->row['email'],
                topic: $this->row['topico'],
                recurring: $this->row['recorrente'],
                alternativeHosts: $this->row['anfitrioes'] ?: null,
                agenda: ZoomAgenda::build($this->row['curso'], $this->row['professor']),
            );

            $progress->updateRow($batchId, $this->rowIndex, [
                'status' => 'sucesso',
                'join_url' => $data['join_url'] ?? '',
                'meeting_id' => (string) ($data['id'] ?? ''),
                'mensagem' => 'Reunião criada com sucesso.',
            ]);

            $meetings->saveFromZoomPayload([
                'zoom_meeting_id' => $data['id'] ?? '',
                'host_email' => $this->row['email'],
                'topic' => $this->row['topico'],
                'curso' => $this->row['curso'],
                'professor' => $this->row['professor'],
                'recurring' => $this->row['recorrente'],
                'join_url' => $data['join_url'] ?? '',
                'start_url' => $data['start_url'] ?? '',
                'scheduled_at_raw' => $data['created_at'] ?? null,
            ], $this->row['anfitrioes'] ?? []);
        } catch (ZoomApiException $e) {
            $progress->updateRow($batchId, $this->rowIndex, ['status' => 'erro', 'mensagem' => $e->getMessage()]);
        } catch (\Throwable $e) {
            $progress->updateRow($batchId, $this->rowIndex, ['status' => 'erro', 'mensagem' => "Erro inesperado: {$e->getMessage()}"]);
        }
    }
}
