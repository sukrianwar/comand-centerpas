<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\FormatsReportSheet;
use App\Models\TankInspection;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class TankInspectionAnswerSheet implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithTitle
{
    use FormatsReportSheet;

    public function __construct(private readonly Collection $inspections) {}

    public function array(): array
    {
        $rows = [[
            'Kode',
            'Plat Nomor',
            'Tanggal Pengecekan',
            'Item Checklist',
            'Hasil',
            'Catatan Item',
        ]];

        foreach ($this->inspections as $inspection) {
            /** @var TankInspection $inspection */
            foreach ($inspection->answers as $answer) {
                $rows[] = [
                    $inspection->code(),
                    $inspection->plate_number,
                    $inspection->inspected_at?->format('d/m/Y H:i'),
                    $answer->item_name,
                    TankInspection::RESULTS[$answer->result] ?? $answer->result,
                    $answer->notes ?: '-',
                ];
            }
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Detail Checklist';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 13,
            'B' => 16,
            'C' => 20,
            'D' => 40,
            'E' => 16,
            'F' => 40,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $answerCount = $this->inspections->sum(fn ($inspection) => $inspection->answers->count());
                $lastRow = $answerCount + 1;

                $this->applyHeaderRow($sheet, 1, 'F');
                $this->applyTableBorders($sheet, "A1:F{$lastRow}");
                $sheet->getStyle("A2:C{$lastRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E2:E{$lastRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F2:F{$lastRow}")->getAlignment()
                    ->setWrapText(true)
                    ->setVertical(Alignment::VERTICAL_TOP);
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:F{$lastRow}");
                $this->applyPrintLayout($sheet);
            },
        ];
    }
}
