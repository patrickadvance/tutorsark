<?php

namespace App\Modules\School\ResultManagement\Exports;

use App\Modules\School\ResultManagement\Models\ScoreType;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithDefaultStyles;
use Maatwebsite\Excel\Concerns\WithProperties;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Style\Style;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ScoreTemplateExport implements FromArray, WithStyles, WithTitle, WithColumnWidths, WithDefaultStyles, WithProperties
{
    // ── Row layout ────────────────────────────────────────────────────────────
    // Row 1  : Banner (school name + "SCORE SHEET")
    // Row 2  : blank gap
    // Row 3  : Class         | Session
    // Row 4  : Subject       | Term
    // Row 5  : Subject Teacher | Classroom
    // Row 6  : Students enrolled | Generated timestamp
    // Row 7  : blank separator / indigo accent line
    // Row 8  : Column headers
    // Row 9+ : Student data
    protected const INFO_ROWS   = 7;
    protected const HEADING_ROW = 8;
    protected const FIRST_DATA  = 9;

    // ── Colour palette ────────────────────────────────────────────────────────
    protected const BG_BANNER      = 'FF1E1B4B'; // indigo-950
    protected const BG_INFO_STRIPE = 'FFEEF2FF'; // indigo-50
    protected const BG_INFO_LABEL  = 'FFF1F5F9'; // slate-100
    protected const FG_INFO_LABEL  = 'FF64748B'; // slate-500
    protected const FG_INFO_VALUE  = 'FF0F172A'; // slate-900
    protected const BG_HDR_META    = 'FF0F172A'; // slate-900 — ID + Name header
    protected const BG_HDR_SCORE   = 'FF3730A3'; // indigo-800 — score col headers
    protected const FG_WHITE       = 'FFFFFFFF';
    protected const BG_UUID        = 'FFF1F5F9'; // slate-100
    protected const FG_UUID        = 'FFCBD5E1'; // slate-300
    protected const BG_NAME_ODD    = 'FFFFFFFF';
    protected const BG_NAME_EVEN   = 'FFF8FAFC'; // slate-50
    protected const BG_SCORE_EMPTY = 'FFFFFBEB'; // amber-50   — "fill me in"
    protected const BG_SCORE_ALT   = 'FFFFF3CD'; // amber-100  — even-row tint
    protected const BG_SCORE_DONE  = 'FFF0FDF4'; // green-50   — already entered
    protected const CLR_BORDER     = 'FFE2E8F0'; // slate-200
    protected const CLR_BORDER_OUT = 'FF94A3B8'; // slate-400
    protected const CLR_DIVIDER    = 'FF6366F1'; // indigo-500

    public function __construct(
        private Collection $students,          // AcademicStudent with 'user' eager-loaded
        private Collection $scoreTypes,         // ScoreType ordered by position
        private Collection $existingScores,     // Score keyed by "{studentId}_{scoreTypeId}"
        private string $sheetTitle      = 'Scores',
        private string $schoolName      = '',
        private string $className       = '',
        private string $sessionName     = '',
        private string $subjectName     = '',
        private string $subjectCode     = '',
        private string $termName        = '',
        private string $subjectTeacher  = '',
        private string $classRoom       = '',
        private string $generatedBy     = '',
    ) {}

    // ── Sheet title (tab name) ────────────────────────────────────────────────

    public function title(): string
    {
        return substr($this->sheetTitle, 0, 31);
    }

    // ── Workbook metadata ─────────────────────────────────────────────────────

    public function properties(): array
    {
        return [
            'title'   => "Score Sheet — {$this->className}",
            'subject' => "{$this->subjectName} ({$this->subjectCode}) / {$this->termName}",
            'creator' => 'TutorsArk',
            'company' => $this->schoolName,
        ];
    }

    // ── Column widths ─────────────────────────────────────────────────────────

    public function columnWidths(): array
    {
        $widths = ['A' => 36, 'B' => 30];
        foreach ($this->scoreTypes as $i => $_) {
            $widths[Coordinate::stringFromColumnIndex($i + 3)] = 14;
        }
        return $widths;
    }

    // ── Default base style ────────────────────────────────────────────────────

    public function defaultStyles(Style $defaultStyle): array
    {
        return [
            'font'      => ['name' => 'Calibri', 'size' => 11],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ];
    }

    // ── Row data (info block + headers + students) ────────────────────────────

    public function array(): array
    {
        $totalCols = $this->scoreTypes->count() + 2;
        $blank     = array_fill(0, $totalCols, null);
        $banner    = ($this->schoolName ? strtoupper($this->schoolName) . '  ·  ' : '') . 'SCORE SHEET';

        $rows = [
            // Row 1: Banner
            array_merge([$banner], array_fill(0, $totalCols - 1, null)),
            // Row 2: blank
            $blank,
            // Row 3: Class | Session
            $this->infoRow('Class', $this->className, 'Session', $this->sessionName, $totalCols),
            // Row 4: Subject | Term
            $this->infoRow(
                'Subject',
                trim($this->subjectName . ($this->subjectCode ? " ({$this->subjectCode})" : '')),
                'Term',
                $this->termName,
                $totalCols,
            ),
            // Row 5: Subject Teacher | Classroom
            $this->infoRow(
                'Subject Teacher',
                $this->subjectTeacher ?: '—',
                'Classroom',
                $this->classRoom ?: '—',
                $totalCols,
            ),
            // Row 6: Student count | Generated
            $this->infoRow(
                'Students',
                (string) $this->students->count(),
                'Generated',
                now()->format('d M Y, g:i A') . ($this->generatedBy ? "  —  {$this->generatedBy}" : ''),
                $totalCols,
            ),
            // Row 7: blank separator
            $blank,
            // Row 8: Column headers (detected dynamically on import via "Student Name" sentinel)
            array_merge(
                ['ID (do not edit)', 'Student Name'],
                $this->scoreTypes->map(fn (ScoreType $st) => "{$st->code}\n(max: {$st->max_score})")->toArray(),
            ),
        ];

        // Rows 9+: student data
        foreach ($this->students as $student) {
            $row = [$student->uuid, $student->user?->name ?? ''];
            foreach ($this->scoreTypes as $st) {
                $score = $this->existingScores->get("{$student->id}_{$st->id}");
                $row[] = $score ? (float) $score->score : null;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Build a single info row: [label1, value1, null, label2, value2, null...]
     * Slots 3 (D) and 4 (E) are only populated when enough columns are available.
     */
    private function infoRow(string $label1, string $val1, string $label2, string $val2, int $totalCols): array
    {
        $row    = array_fill(0, $totalCols, null);
        $row[0] = $label1;
        $row[1] = $val1;
        if ($totalCols >= 4) {
            $row[3] = $label2;
        }
        if ($totalCols >= 5) {
            $row[4] = $val2;
        }
        return $row;
    }

    // ── Styles ────────────────────────────────────────────────────────────────

    public function styles(Worksheet $sheet): void
    {
        $studentCount  = $this->students->count();
        $scoreColCount = $this->scoreTypes->count();
        $totalCols     = $scoreColCount + 2;
        $lastCol       = Coordinate::stringFromColumnIndex($totalCols);
        $firstScoreCol = Coordinate::stringFromColumnIndex(3);
        $lastDataRow   = static::FIRST_DATA + $studentCount - 1;
        $tableLastRow  = max($lastDataRow, static::HEADING_ROW);

        $this->styleRowHeights($sheet, $tableLastRow);
        $this->styleInfoBlock($sheet, $totalCols, $lastCol);
        $this->styleColumnHeaders($sheet, $lastCol, $firstScoreCol, $scoreColCount);

        if ($studentCount > 0) {
            $this->styleDataRows($sheet, $firstScoreCol, $lastCol, $lastDataRow, $scoreColCount, $totalCols);
        }

        $this->styleTableBorders($sheet, $lastCol, $tableLastRow, $scoreColCount);
        $sheet->freezePane('C' . static::FIRST_DATA);
    }

    private function styleRowHeights(Worksheet $sheet, int $tableLastRow): void
    {
        $firstData  = static::FIRST_DATA;
        $headingRow = static::HEADING_ROW;

        $sheet->getRowDimension(1)->setRowHeight(42);
        $sheet->getRowDimension(2)->setRowHeight(5);
        for ($r = 3; $r <= 6; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(22);
        }
        $sheet->getRowDimension(7)->setRowHeight(10);
        $sheet->getRowDimension($headingRow)->setRowHeight(44);
        for ($r = $firstData; $r <= max($tableLastRow, $firstData); $r++) {
            $sheet->getRowDimension($r)->setRowHeight(22);
        }
    }

    private function styleInfoBlock(Worksheet $sheet, int $totalCols, string $lastCol): void
    {
        // ── Row 1: Banner ────────────────────────────────────────────────────
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['argb' => static::FG_WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_BANNER]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // ── Row 2: Thin indigo gap ────────────────────────────────────────────
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_INFO_STRIPE]],
        ]);

        // ── Rows 3-6: Info block ─────────────────────────────────────────────
        $labelStyle = [
            'font'      => ['bold' => true, 'size' => 8, 'color' => ['argb' => static::FG_INFO_LABEL]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_INFO_LABEL]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $valueStyle = [
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['argb' => static::FG_INFO_VALUE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1, 'vertical' => Alignment::VERTICAL_CENTER],
        ];

        for ($r = 3; $r <= 6; $r++) {
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF9FAFB']],
            ]);
            $sheet->getStyle("A{$r}")->applyFromArray($labelStyle);
            if ($totalCols >= 3) {
                $sheet->mergeCells("B{$r}:C{$r}");
            }
            $sheet->getStyle("B{$r}")->applyFromArray($valueStyle);
            if ($totalCols >= 4) {
                $sheet->getStyle("D{$r}")->applyFromArray($labelStyle);
            }
            if ($totalCols >= 5) {
                $sheet->mergeCells("E{$r}:{$lastCol}{$r}");
                $sheet->getStyle("E{$r}")->applyFromArray($valueStyle);
            }
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['argb' => static::CLR_BORDER]],
                ],
            ]);
        }

        // Medium left accent on label columns (A and D)
        for ($r = 3; $r <= 6; $r++) {
            $sheet->getStyle("A{$r}")->applyFromArray([
                'borders' => ['left' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => static::CLR_DIVIDER]]],
            ]);
        }
        if ($totalCols >= 4) {
            for ($r = 3; $r <= 6; $r++) {
                $sheet->getStyle("D{$r}")->applyFromArray([
                    'borders' => ['left' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => static::CLR_DIVIDER]]],
                ]);
            }
        }

        // ── Row 7: accent separator ───────────────────────────────────────────
        $sheet->getStyle("A7:{$lastCol}7")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_INFO_STRIPE]],
        ]);
    }

    private function styleColumnHeaders(Worksheet $sheet, string $lastCol, string $firstScoreCol, int $scoreColCount): void
    {
        $h = static::HEADING_ROW;

        $sheet->getStyle("A{$h}:B{$h}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['argb' => static::FG_WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_HDR_META]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        if ($scoreColCount > 0) {
            $sheet->getStyle("{$firstScoreCol}{$h}:{$lastCol}{$h}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 10, 'color' => ['argb' => static::FG_WHITE]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_HDR_SCORE]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
        }
    }

    private function styleDataRows(Worksheet $sheet, string $firstScoreCol, string $lastCol, int $lastDataRow, int $scoreColCount, int $totalCols): void
    {
        $firstData = static::FIRST_DATA;

        // UUID column: grayed out
        $sheet->getStyle("A{$firstData}:A{$lastDataRow}")->applyFromArray([
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_UUID]],
            'font'      => ['size' => 7.5, 'color' => ['argb' => static::FG_UUID]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);

        // Score cells: amber baseline
        if ($scoreColCount > 0) {
            $sheet->getStyle("{$firstScoreCol}{$firstData}:{$lastCol}{$lastDataRow}")->applyFromArray([
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_SCORE_EMPTY]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
        }

        // Per-row alternating + green overrides for pre-filled scores
        foreach ($this->students as $rowIdx => $student) {
            $excelRow  = $firstData + $rowIdx;
            $isEvenRow = ($rowIdx % 2 === 1);

            $sheet->getStyle("B{$excelRow}")->applyFromArray([
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $isEvenRow ? static::BG_NAME_EVEN : static::BG_NAME_ODD]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
            ]);

            foreach ($this->scoreTypes as $colOffset => $st) {
                $colLetter = Coordinate::stringFromColumnIndex($colOffset + 3);
                $hasFill   = $this->existingScores->has("{$student->id}_{$st->id}");

                if ($hasFill) {
                    $sheet->getStyle("{$colLetter}{$excelRow}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_SCORE_DONE]],
                        'font' => ['bold' => true],
                    ]);
                } elseif ($isEvenRow) {
                    $sheet->getStyle("{$colLetter}{$excelRow}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => static::BG_SCORE_ALT]],
                    ]);
                }
            }
        }

        // Data validation: stop + tooltip on each score column
        foreach ($this->scoreTypes as $colOffset => $st) {
            $colLetter = Coordinate::stringFromColumnIndex($colOffset + 3);
            $sqref     = "{$colLetter}{$firstData}:{$colLetter}{$lastDataRow}";
            $max       = number_format((float) $st->max_score, 2, '.', '');

            $v = $sheet->getCell("{$colLetter}{$firstData}")->getDataValidation();
            $v->setSqref($sqref);
            $v->setType(DataValidation::TYPE_DECIMAL);
            $v->setErrorStyle(DataValidation::STYLE_STOP);
            $v->setAllowBlank(true);
            $v->setShowInputMessage(true);
            $v->setShowErrorMessage(true);
            $v->setPromptTitle($st->name);
            $v->setPrompt("Enter a score between 0 and {$max}");
            $v->setErrorTitle('Invalid Score');
            $v->setError("Score must be a number between 0 and {$max}.");
            $v->setOperator(DataValidation::OPERATOR_BETWEEN);
            $v->setFormula1('0');
            $v->setFormula2($max);
        }

        // Sheet protection: lock UUID + Name, leave score cells editable
        $sheet->getProtection()->setSheet(true);
        for ($c = 3; $c <= $totalCols; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $sheet->getStyle("{$colLetter}{$firstData}:{$colLetter}{$lastDataRow}")
                ->getProtection()
                ->setLocked(Protection::PROTECTION_UNPROTECTED);
        }
    }

    private function styleTableBorders(Worksheet $sheet, string $lastCol, int $tableLastRow, int $scoreColCount): void
    {
        $h          = static::HEADING_ROW;
        $tableRange = "A{$h}:{$lastCol}{$tableLastRow}";

        $sheet->getStyle($tableRange)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => static::CLR_BORDER]]],
        ]);
        $sheet->getStyle($tableRange)->applyFromArray([
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => static::CLR_BORDER_OUT]]],
        ]);

        if ($scoreColCount > 0) {
            $sheet->getStyle("B{$h}:B{$tableLastRow}")->applyFromArray([
                'borders' => ['right' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => static::CLR_DIVIDER]]],
            ]);
        }
    }
}
