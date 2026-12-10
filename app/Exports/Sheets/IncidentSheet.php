<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\FormatsReportSheet;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class IncidentSheet implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithTitle
{
    use FormatsReportSheet;

    public function __construct(private readonly array $report) {}

    public function array(): array
    {
        $rows = [[
            'Tanggal Lapor',
            'Kode',
            'Judul',
            'Kategori',
            'Pelapor',
            'Area',
            'Deskripsi',
        ]];

        foreach ($this->report['incidents'] as $incident) {
            $rows[] = [
                $incident['reported_at'],
                $incident['code'],
                $incident['title'],
                $incident['category'],
                $incident['reporter'],
                $incident['area'],
                $incident['description'],
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Temuan';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 22,
            'B' => 12,
            'C' => 38,
            'D' => 20,
            'E' => 24,
            'F' => 30,
            'G' => 48,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = count($this->report['incidents']) + 1;

                $this->applyHeaderRow($sheet, 1, 'G');
                $this->applyTableBorders($sheet, "A1:G{$lastRow}");
                $sheet->getStyle("A2:B{$lastRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G2:G{$lastRow}")->getAlignment()
                    ->setWrapText(true)
                    ->setVertical(Alignment::VERTICAL_TOP);
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:G{$lastRow}");
                $this->applyPrintLayout($sheet);
            },
        ];
    }
}
