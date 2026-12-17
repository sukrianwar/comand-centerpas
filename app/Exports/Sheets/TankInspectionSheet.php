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

class TankInspectionSheet implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithTitle
{
    use FormatsReportSheet;

    public function __construct(private readonly Collection $inspections) {}

    public function array(): array
    {
        $rows = [[
            'No',
            'Kode',
            'Tanggal Pengecekan',
            'Plat Nomor',
            'Nama Sopir',
            'Perusahaan',
            'Petugas',
            'Status',
            'Email Approver',
            'Waktu Approval',
            'Catatan Approval',
            'Catatan Petugas',
            'Jumlah Foto',
        ]];

        foreach ($this->inspections->values() as $index => $inspection) {
            /** @var TankInspection $inspection */
            $rows[] = [
                $index + 1,
                $inspection->code(),
                $inspection->inspected_at?->format('d/m/Y H:i'),
                $inspection->plate_number,
                $inspection->driver_name,
                $inspection->company ?: '-',
                $inspection->user?->name ?? '-',
                TankInspection::STATUSES[$inspection->status] ?? $inspection->status,
                $inspection->approval_email ?: '-',
                $inspection->approved_at?->format('d/m/Y H:i') ?: '-',
                $inspection->approval_notes ?: '-',
                $inspection->notes ?: '-',
                $inspection->answers->sum(fn ($answer) => $answer->photos->count()),
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Pengecekan Tangki';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 13,
            'C' => 20,
            'D' => 16,
            'E' => 24,
            'F' => 24,
            'G' => 24,
            'H' => 20,
            'I' => 26,
            'J' => 20,
            'K' => 36,
            'L' => 36,
            'M' => 12,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $this->inspections->count() + 1;

                $this->applyHeaderRow($sheet, 1, 'M');
                $this->applyTableBorders($sheet, "A1:M{$lastRow}");
                $sheet->getStyle("A2:C{$lastRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("K2:L{$lastRow}")->getAlignment()
                    ->setWrapText(true)
                    ->setVertical(Alignment::VERTICAL_TOP);
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:M{$lastRow}");
                $this->applyPrintLayout($sheet);
            },
        ];
    }
}
