<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Zoom;

use App\Domain\Zoom\Actions\DispatchBulkMeetingCreation;
use App\Domain\Zoom\Exceptions\SheetException;
use App\Domain\Zoom\Services\BulkMeetingProgressStore;
use App\Domain\Zoom\Services\MeetingSheetReader;
use App\Domain\Zoom\Services\MeetingSheetWriter;
use Illuminate\Support\Facades\Bus;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Replaces the legacy "zoom adm" index.html + app.py's /upload, /progresso,
 * /resultado routes. Progress is polled via wire:poll instead of the
 * original JS fetch loop.
 */
#[Layout('components.layouts.admin')]
class BulkUpload extends Component
{
    use WithFileUploads;

    public $spreadsheet = null;
    public ?string $batchId = null;
    public ?string $error = null;

    public function upload(MeetingSheetReader $reader, DispatchBulkMeetingCreation $dispatcher): void
    {
        $this->error = null;
        $this->validate(['spreadsheet' => 'required|file|mimes:xlsx,xlsm']);

        try {
            $meetings = $reader->read($this->spreadsheet->getRealPath());
        } catch (SheetException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $batch = $dispatcher->execute($meetings);
        $this->batchId = $batch->id;
        $this->spreadsheet = null;
    }

    public function downloadTemplate(MeetingSheetWriter $writer)
    {
        return response()->streamDownload(
            fn () => print($writer->buildTemplate()),
            'modelo_reunioes_zoom.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function downloadResult(BulkMeetingProgressStore $progress)
    {
        $xlsx = $this->batchId ? $progress->resultFile($this->batchId) : null;
        abort_unless($xlsx, 404);

        return response()->streamDownload(
            fn () => print($xlsx),
            'resultado_reunioes_zoom.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function render(BulkMeetingProgressStore $progress)
    {
        $batch = $this->batchId ? Bus::findBatch($this->batchId) : null;

        return view('livewire.admin.zoom.bulk-upload', [
            'batch' => $batch,
            'rows' => $this->batchId ? $progress->rows($this->batchId) : [],
            'resultReady' => $batch?->finished() && $this->batchId && $progress->resultFile($this->batchId),
        ]);
    }
}
