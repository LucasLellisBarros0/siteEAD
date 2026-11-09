<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Zoom\Jobs\BackfillZoomMeetingsJob;
use Illuminate\Console\Command;

/**
 * Artisan equivalent of the legacy "zoom adm"/backfill_zoom.py CLI script.
 * Schedulable via App\Console\Kernel (routes/console.php `Schedule::command`).
 *
 *   php artisan zoom:backfill --days=60 --delay=0.5
 *   php artisan zoom:backfill --hosts-file=/path/to/hosts.txt --sync
 */
class ZoomBackfillMeetings extends Command
{
    protected $signature = 'zoom:backfill
        {--days=60 : Buscar reuniões criadas nos últimos N dias}
        {--delay=0.5 : Pausa em segundos entre chamadas à API Zoom}
        {--hosts-file= : Arquivo com um e-mail de anfitrião por linha (padrão: storage/app/zoom/hosts_backfill.txt)}
        {--sync : Executa de forma síncrona em vez de enfileirar}';

    protected $description = 'Busca no Zoom as reuniões já existentes dos hosts cadastrados e grava as que faltam no banco.';

    public function handle(): int
    {
        $hostsFile = $this->option('hosts-file') ?: storage_path('app/zoom/hosts_backfill.txt');

        if (!is_file($hostsFile)) {
            $this->error("Arquivo de hosts não encontrado: {$hostsFile}");

            return self::FAILURE;
        }

        $hosts = collect(file($hostsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter(fn ($line) => $line !== '' && !str_starts_with($line, '#'))
            ->values()
            ->all();

        if ($hosts === []) {
            $this->error("Nenhum host encontrado em {$hostsFile}.");

            return self::FAILURE;
        }

        if (BackfillZoomMeetingsJob::status()['running'] ?? false) {
            $this->warn('Já existe uma atualização em andamento.');

            return self::FAILURE;
        }

        $job = new BackfillZoomMeetingsJob($hosts, (int) $this->option('days'), (float) $this->option('delay'));

        $this->info(sprintf('Iniciando backfill: %d hosts, últimos %s dias.', count($hosts), $this->option('days')));

        if ($this->option('sync')) {
            dispatch_sync($job);
        } else {
            dispatch($job);
        }

        $this->info('Backfill ' . ($this->option('sync') ? 'concluído.' : 'enfileirado — acompanhe em /admin/zoom/meetings.'));

        return self::SUCCESS;
    }
}
