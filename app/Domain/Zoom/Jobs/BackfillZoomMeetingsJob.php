<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Jobs;

use App\Domain\Zoom\Exceptions\ZoomApiException;
use App\Domain\Zoom\Repositories\MeetingRepositoryInterface;
use App\Domain\Zoom\Services\ZoomClient;
use App\Domain\Zoom\Support\ZoomAgenda;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Finds Zoom meetings already existing for the configured hosts and saves
 * the ones not yet known locally. Direct port of the legacy
 * "zoom adm"/backfill_zoom.py::run_backfill(), queued instead of a
 * background thread. Progress is kept in cache under `zoom:backfill:status`
 * for the admin panel to poll (replaces backfill_jobs.py's in-memory dict).
 */
class BackfillZoomMeetingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    private const STATUS_CACHE_KEY = 'zoom:backfill:status';
    private const STATUS_TTL_SECONDS = 86400;

    public int $timeout = 3600;

    public function __construct(
        private readonly array $hosts,
        private readonly int $days = 60,
        private readonly float $delaySeconds = 0.5,
    ) {
    }

    public function handle(ZoomClient $zoomClient, MeetingRepositoryInterface $meetings): void
    {
        $this->setStatus([
            'running' => true,
            'total_hosts' => count($this->hosts),
            'hosts_processados' => 0,
            'encontradas' => 0,
            'novas' => 0,
            'avisos' => [],
            'erro_fatal' => null,
            'finished' => false,
        ]);

        $cutoff = Carbon::now('UTC')->subDays($this->days);
        $encontradas = 0;
        $novas = 0;
        $avisos = [];

        try {
            foreach ($this->hosts as $i => $host) {
                $candidatas = $this->listMeetingsForHost($zoomClient, $host, $cutoff, $avisos);
                $encontradas += count($candidatas);

                $existingIds = $meetings->existingZoomIds(array_map(static fn ($m) => (string) $m['id'], $candidatas));
                $newOnes = array_filter($candidatas, static fn ($m) => !in_array((string) $m['id'], $existingIds, true));

                foreach ($newOnes as $meeting) {
                    if ($this->fetchAndSave($zoomClient, $meetings, $meeting['id'], $host)) {
                        $novas++;
                    }
                    usleep((int) ($this->delaySeconds * 1_000_000));
                }

                $this->setStatus([
                    'hosts_processados' => $i + 1,
                    'encontradas' => $encontradas,
                    'novas' => $novas,
                ]);
            }

            $this->setStatus(['avisos' => $avisos, 'finished' => true, 'running' => false]);
        } catch (ZoomApiException $e) {
            Log::warning('Zoom backfill falhou: credenciais inválidas', ['message' => $e->getMessage()]);
            $this->setStatus(['erro_fatal' => "Credenciais Zoom inválidas: {$e->getMessage()}", 'finished' => true, 'running' => false]);
        } catch (\Throwable $e) {
            Log::error('Zoom backfill falhou inesperadamente', ['exception' => $e]);
            $this->setStatus(['erro_fatal' => "Erro inesperado: {$e->getMessage()}", 'finished' => true, 'running' => false]);
        }
    }

    private function listMeetingsForHost(ZoomClient $zoomClient, string $host, Carbon $cutoff, array &$avisos): array
    {
        $candidatas = [];
        $nextPageToken = null;

        do {
            try {
                $data = $zoomClient->listUserMeetings($host, $nextPageToken);
            } catch (ZoomApiException $e) {
                $avisos[] = "Falha ao listar reuniões de {$host}: {$e->getMessage()}";
                break;
            }

            foreach ($data['meetings'] ?? [] as $meeting) {
                if (Carbon::parse($meeting['created_at'])->greaterThanOrEqualTo($cutoff)) {
                    $candidatas[] = $meeting;
                }
            }

            $nextPageToken = $data['next_page_token'] ?? null;
            usleep((int) ($this->delaySeconds * 1_000_000));
        } while ($nextPageToken);

        return $candidatas;
    }

    private function fetchAndSave(ZoomClient $zoomClient, MeetingRepositoryInterface $meetings, int|string $meetingId, string $host): bool
    {
        try {
            $data = $zoomClient->getMeeting((string) $meetingId);
        } catch (ZoomApiException) {
            return false;
        }

        [$curso, $professor] = ZoomAgenda::extract($data['agenda'] ?? null);
        $altHostsRaw = $data['settings']['alternative_hosts'] ?? '';
        // Zoom normally separates by comma, but hosts typed directly in the Zoom UI sometimes use ";".
        $alternativeHosts = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', (string) $altHostsRaw))));

        try {
            $meetings->saveFromZoomPayload([
                'zoom_meeting_id' => $data['id'] ?? $meetingId,
                'host_email' => $data['host_email'] ?? $host,
                'topic' => $data['topic'] ?? '',
                'curso' => $curso,
                'professor' => $professor,
                'recurring' => ($data['type'] ?? null) === 3,
                'join_url' => $data['join_url'] ?? '',
                'start_url' => $data['start_url'] ?? '',
                'scheduled_at_raw' => $data['created_at'] ?? null,
            ], $alternativeHosts);

            return true;
        } catch (\Throwable $e) {
            Log::warning("Falha ao salvar reunião {$meetingId} ({$host})", ['exception' => $e]);

            return false;
        }
    }

    public static function status(): ?array
    {
        return Cache::get(self::STATUS_CACHE_KEY);
    }

    private function setStatus(array $changes): void
    {
        $current = Cache::get(self::STATUS_CACHE_KEY, []);
        Cache::put(self::STATUS_CACHE_KEY, array_merge($current, $changes), self::STATUS_TTL_SECONDS);
    }
}
