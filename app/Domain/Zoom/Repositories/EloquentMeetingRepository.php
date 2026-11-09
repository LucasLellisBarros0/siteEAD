<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Repositories;

use App\Domain\Shared\Repositories\EloquentRepository;
use App\Models\AlternativeHost;
use App\Models\Meeting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/** @extends EloquentRepository<Meeting> */
class EloquentMeetingRepository extends EloquentRepository implements MeetingRepositoryInterface
{
    protected function modelClass(): string
    {
        return Meeting::class;
    }

    public function search(array $filters, int $page = 1, int $perPage = 20): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));

        $query = Meeting::query()->with('alternativeHosts')->orderByDesc('scheduled_at');

        if ($hostEmail = trim((string) ($filters['host_email'] ?? ''))) {
            $query->where('host_email', 'like', "%{$hostEmail}%");
        }

        if ($altHostEmail = trim((string) ($filters['alt_host_email'] ?? ''))) {
            $query->whereHas('alternativeHosts', fn ($q) => $q->where('email', 'like', "%{$altHostEmail}%"));
        }

        if ($curso = trim((string) ($filters['curso'] ?? ''))) {
            $query->where('curso', 'like', "%{$curso}%");
        }

        if ($professor = trim((string) ($filters['professor'] ?? ''))) {
            $query->where('professor', 'like', "%{$professor}%");
        }

        if ($topico = trim((string) ($filters['topico'] ?? ''))) {
            $query->where('topic', 'like', "%{$topico}%");
        }

        return $query->paginate($perPage, page: max(1, $page));
    }

    public function saveFromZoomPayload(array $attributes, array $alternativeHosts = []): Meeting
    {
        $zoomMeetingId = (string) $attributes['zoom_meeting_id'];
        $existing = Meeting::query()->where('zoom_meeting_id', $zoomMeetingId)->first();

        $scheduledAt = $existing?->scheduled_at
            ?? (isset($attributes['scheduled_at_raw'])
                ? Carbon::parse($attributes['scheduled_at_raw'])
                : now());

        $meeting = Meeting::query()->updateOrCreate(
            ['zoom_meeting_id' => $zoomMeetingId],
            [
                'host_email' => $attributes['host_email'],
                'topic' => $attributes['topic'],
                'curso' => $attributes['curso'] ?: null,
                'professor' => $attributes['professor'] ?: null,
                'recurring' => (bool) ($attributes['recurring'] ?? false),
                'join_url' => $attributes['join_url'] ?? null,
                'start_url' => $attributes['start_url'] ?? null,
                'scheduled_at' => $scheduledAt,
            ]
        );

        if ($alternativeHosts !== []) {
            foreach (array_unique(array_map('trim', $alternativeHosts)) as $email) {
                if ($email === '') {
                    continue;
                }
                AlternativeHost::query()->firstOrCreate(['meeting_id' => $meeting->id, 'email' => $email]);
            }
        }

        return $meeting->refresh();
    }

    public function existingZoomIds(array $zoomMeetingIds): array
    {
        if ($zoomMeetingIds === []) {
            return [];
        }

        return Meeting::query()
            ->whereIn('zoom_meeting_id', $zoomMeetingIds)
            ->pluck('zoom_meeting_id')
            ->all();
    }

    public function replaceAlternativeHosts(Meeting $meeting, array $emails): void
    {
        $emails = array_values(array_unique(array_filter(array_map('trim', $emails))));

        $meeting->alternativeHosts()->delete();
        foreach ($emails as $email) {
            $meeting->alternativeHosts()->create(['email' => $email]);
        }
    }
}
