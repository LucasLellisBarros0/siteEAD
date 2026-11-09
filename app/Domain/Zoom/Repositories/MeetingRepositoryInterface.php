<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Repositories;

use App\Domain\Shared\Repositories\CrudRepository;
use App\Models\Meeting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Ported from the legacy "zoom adm"/db.py module. @extends CrudRepository<Meeting>
 */
interface MeetingRepositoryInterface extends CrudRepository
{
    /** Paginated search equivalent to db.py::search_meetings(). */
    public function search(array $filters, int $page = 1, int $perPage = 20): LengthAwarePaginator;

    /** Upsert by zoom_meeting_id, replacing its alternative hosts. Equivalent to db.py::save_meeting(). */
    public function saveFromZoomPayload(array $attributes, array $alternativeHosts = []): Meeting;

    /** @param string[] $zoomMeetingIds */
    public function existingZoomIds(array $zoomMeetingIds): array;

    /** @param string[] $emails */
    public function replaceAlternativeHosts(Meeting $meeting, array $emails): void;
}
