<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Services;

use App\Domain\Zoom\Exceptions\SheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Direct port of the legacy "zoom adm"/excel_io.py::read_meetings_sheet().
 * Tolerates header synonyms/accents, exactly like the Python original.
 */
class MeetingSheetReader
{
    private const HEADER_ALIASES = [
        'email' => ['e-mail', 'email', 'conta zoom', 'e mail'],
        'topico' => ['reuniao zoom', 'reunião zoom', 'topico', 'tópico', 'nome da reuniao', 'nome da reunião', 'assunto'],
        'curso' => ['curso'],
        'professor' => ['professor', 'nome do professor', 'docente'],
        'recorrente' => ['reuniao recorrente', 'reunião recorrente', 'recorrente', 'marcar reuniao recorrente'],
        'anfitriao1' => ['anfitriao alternativo 1', 'anfitrião alternativo 1', 'anfitriao alternativo', 'host alternativo 1'],
        'anfitriao2' => ['anfitriao alternativo 2', 'anfitrião alternativo 2', 'host alternativo 2'],
    ];

    private const TRUE_VALUES = ['sim', 's', 'true', 'verdadeiro', '1', 'x', 'yes', 'y'];

    /** @return array<int, array{row:int,email:string,topico:string,curso:string,professor:string,recorrente:bool,anfitrioes:string[]}> */
    public function read(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if ($rows === []) {
            throw new SheetException('Planilha vazia.');
        }

        $headers = array_map(static fn ($h) => (string) ($h ?? ''), array_shift($rows));

        $colEmail = $this->findColumn($headers, self::HEADER_ALIASES['email']);
        $colTopico = $this->findColumn($headers, self::HEADER_ALIASES['topico']);
        $colCurso = $this->findColumn($headers, self::HEADER_ALIASES['curso']);
        $colProfessor = $this->findColumn($headers, self::HEADER_ALIASES['professor']);
        $colRecorrente = $this->findColumn($headers, self::HEADER_ALIASES['recorrente']);
        $colHost1 = $this->findColumn($headers, self::HEADER_ALIASES['anfitriao1']);
        $colHost2 = $this->findColumn($headers, self::HEADER_ALIASES['anfitriao2']);

        $missing = [];
        if ($colEmail === null) {
            $missing[] = 'E-mail';
        }
        if ($colTopico === null) {
            $missing[] = 'Reunião Zoom';
        }
        if ($missing !== []) {
            throw new SheetException('Colunas obrigatórias não encontradas na planilha: ' . implode(', ', $missing));
        }

        $meetings = [];
        foreach ($rows as $i => $row) {
            $rowNumber = $i + 2; // header is row 1
            if ($this->isBlankRow($row)) {
                continue;
            }

            $email = trim((string) ($this->cell($row, $colEmail) ?? ''));
            $topico = trim((string) ($this->cell($row, $colTopico) ?? ''));
            if ($email === '' && $topico === '') {
                continue;
            }

            $recorrenteRaw = $this->cell($row, $colRecorrente);
            if ($recorrenteRaw === null || trim((string) $recorrenteRaw) === '') {
                $recorrente = true; // default: recorrente sem horário fixo
            } elseif (is_bool($recorrenteRaw)) {
                $recorrente = $recorrenteRaw;
            } else {
                $recorrente = in_array($this->normalize((string) $recorrenteRaw), self::TRUE_VALUES, true);
            }

            $anfitrioes = [];
            foreach ([$colHost1, $colHost2] as $idx) {
                $value = $this->cell($row, $idx);
                if ($value !== null && trim((string) $value) !== '') {
                    $anfitrioes[] = trim((string) $value);
                }
            }

            $meetings[] = [
                'row' => $rowNumber,
                'email' => $email,
                'topico' => $topico,
                'curso' => trim((string) ($this->cell($row, $colCurso) ?? '')),
                'professor' => trim((string) ($this->cell($row, $colProfessor) ?? '')),
                'recorrente' => $recorrente,
                'anfitrioes' => $anfitrioes,
            ];
        }

        if ($meetings === []) {
            throw new SheetException('Nenhuma linha válida encontrada na planilha.');
        }

        return $meetings;
    }

    private function cell(array $row, ?int $index): mixed
    {
        return $index === null ? null : ($row[$index] ?? null);
    }

    private function isBlankRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;

        return trim(preg_replace('/\s+/', ' ', $transliterated));
    }

    /** @param string[] $aliases */
    private function findColumn(array $headers, array $aliases): ?int
    {
        $normalized = array_map(
            fn ($h) => trim(preg_replace('/\(.*?\)/', '', $this->normalize($h))),
            $headers
        );

        foreach ($aliases as $alias) {
            $index = array_search($this->normalize($alias), $normalized, true);
            if ($index !== false) {
                return $index;
            }
        }

        return null;
    }
}
