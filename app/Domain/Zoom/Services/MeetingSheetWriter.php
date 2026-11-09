<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Direct port of excel_io.py's build_template_workbook()/build_result_workbook(). */
class MeetingSheetWriter
{
    private const HEADER_COLOR = 'FF2D5F8A';
    private const OK_COLOR = 'FFDFF5DF';
    private const ERR_COLOR = 'FFFBE0E0';

    public function buildTemplate(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reuniões');

        $headers = [
            'E-mail', 'Reunião Zoom', 'Curso (opcional)', 'Professor (opcional)',
            'Reunião Recorrente (Sim/Não)', 'Anfitrião Alternativo 1', 'Anfitrião Alternativo 2',
        ];
        $this->writeHeaderRow($sheet, $headers);

        $sheet->fromArray([[
            'professor@univag.edu.br', 'Cálculo I - Turma A', 'Engenharia Civil', 'Fulano da Silva',
            'Sim', 'coordenador@univag.edu.br', '',
        ]], null, 'A2');

        $this->setColumnWidths($sheet, [30, 35, 26, 26, 26, 28, 28]);

        return $this->save($spreadsheet);
    }

    /** @param array<int, array<string, mixed>> $rows job rows, same shape as jobs.php::CreateZoomMeetingJob progress rows */
    public function buildResult(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Resultado');

        $headers = [
            'E-mail', 'Reunião Zoom', 'Curso', 'Professor', 'Reunião Recorrente',
            'Anfitriões Alternativos', 'Status', 'Link de Convite (Join URL)', 'ID da Reunião', 'Mensagem',
        ];
        $this->writeHeaderRow($sheet, $headers);

        $rowNumber = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([[
                $row['email'] ?? '',
                $row['topico'] ?? '',
                $row['curso'] ?? '',
                $row['professor'] ?? '',
                ($row['recorrente'] ?? false) ? 'Sim' : 'Não',
                implode(', ', $row['anfitrioes'] ?? []),
                ($row['status'] ?? '') === 'sucesso' ? 'Sucesso' : 'Erro',
                $row['join_url'] ?? '',
                $row['meeting_id'] ?? '',
                $row['mensagem'] ?? '',
            ]], null, "A{$rowNumber}");

            $fill = ($row['status'] ?? '') === 'sucesso' ? self::OK_COLOR : self::ERR_COLOR;
            $sheet->getStyle("A{$rowNumber}:J{$rowNumber}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($fill);

            $rowNumber++;
        }

        $this->setColumnWidths($sheet, [30, 35, 22, 26, 18, 32, 12, 45, 16, 40]);

        return $this->save($spreadsheet);
    }

    private function writeHeaderRow($sheet, array $headers): void
    {
        $sheet->fromArray([$headers], null, 'A1');
        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $range = "A1:{$lastColumn}1";

        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_COLOR);
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function setColumnWidths($sheet, array $widths): void
    {
        foreach ($widths as $i => $width) {
            $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    /** Writes to a temp file and returns its binary contents (caller deletes the temp file via sys cleanup). */
    private function save(Spreadsheet $spreadsheet): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'zoom_sheet_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);
        $contents = file_get_contents($tmp);
        unlink($tmp);

        return $contents;
    }
}
