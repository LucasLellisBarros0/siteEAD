<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Support;

/** Ported from jobs.py::montar_agenda() and backfill_zoom.py's curso/professor regexes. */
final class ZoomAgenda
{
    public static function build(string $curso, string $professor): ?string
    {
        $parts = [];
        if ($curso !== '') {
            $parts[] = "Curso: {$curso}";
        }
        if ($professor !== '') {
            $parts[] = "Professor: {$professor}";
        }

        return $parts === [] ? null : implode("\n", $parts);
    }

    /** @return array{0: string, 1: string} [curso, professor] */
    public static function extract(?string $agenda): array
    {
        if (!$agenda) {
            return ['', ''];
        }

        $curso = preg_match('/^curso:\s*(.+)$/im', $agenda, $m) ? trim($m[1]) : '';
        $professor = preg_match('/^professor:\s*(.+)$/im', $agenda, $m) ? trim($m[1]) : '';

        return [$curso, $professor];
    }
}
