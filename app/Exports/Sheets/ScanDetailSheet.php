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

class ScanDetailSheet implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithTitle
{
    use FormatsReportSheet;

    public function __construct(private readonly array $report) {}

    public function array(): array
    {
        $rows = [[
            'Tanggal Operasional',
            'Waktu Scan',
            'Shift',
            'Area',
            'Rute',
            'Checkpoint',
            'Petugas',
            'Catatan',
            'Jumlah Foto',
        ]];

        foreach ($this->report['scans'] as $scan) {
            $rows[] = [
                $scan['operational_date'],
                $scan['scanned_at'],
                $scan['shift'],
                $scan['area'],
                $scan['route'],
                $scan['checkpoint'],
                $scan['guard'],
                $scan['notes'],
                $scan['photo_count'],
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Detail Scan';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20,
            'B' => 22,
            'C' => 14,
            'D' => 30,
            'E' => 30,
            'F' => 26,
            'G' => 24,
            'H' => 36,
            'I' => 14,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = count($this->report['scans']) + 1;

                $this->applyHeaderRow($sheet, 1, 'I');
                $this->applyTableBorders($sheet, "A1:I{$lastRow}");
                $sheet->getStyle("A2:C{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I2:I{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A2:A{$lastRow}")->getNumberFormat()->setFormatCode('@');
                $sheet->getStyle("H2:H{$lastRow}")->getAlignment()
                    ->setWrapText(true)
                    ->setVertical(Alignment::VERTICAL_TOP);
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:I{$lastRow}");
                $this->applyPrintLayout($sheet);
            },
        ];
    }
}
