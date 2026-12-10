<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\FormatsReportSheet;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCharts;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Chart\Axis;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class DailySheet implements FromArray, WithCharts, WithColumnWidths, WithEvents, WithStrictNullComparison, WithTitle
{
    use FormatsReportSheet;

    public function __construct(private readonly array $report) {}

    public function array(): array
    {
        $rows = [[
            'Tanggal',
            'Total Checkpoint',
            'Sudah Scan',
            'Terlewat',
            'Menunggu',
            'Persentase',
            'Temuan',
        ]];

        foreach ($this->report['daily'] as $day) {
            $rows[] = [
                Carbon::parse($day['date'])->format('d/m/Y'),
                $day['expected'],
                $day['scanned'],
                $day['missed'],
                $day['pending'],
                $day['percentage'],
                $day['incidents'],
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Tren Harian';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 18,
            'C' => 16,
            'D' => 14,
            'E' => 14,
            'F' => 14,
            'G' => 12,
        ];
    }

    public function charts()
    {
        $lastRow = count($this->report['daily']) + 1;

        if ($lastRow < 2) {
            return [];
        }

        $categories = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "'Tren Harian'!\$A\$2:\$A\${$lastRow}",
                null,
                $lastRow - 1
            ),
        ];

        $labels = [
            new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Tren Harian'!\$B\$1", null, 1),
            new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Tren Harian'!\$C\$1", null, 1),
            new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Tren Harian'!\$G\$1", null, 1),
        ];

        $values = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "'Tren Harian'!\$B\$2:\$B\${$lastRow}",
                null,
                $lastRow - 1
            ),
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "'Tren Harian'!\$C\$2:\$C\${$lastRow}",
                null,
                $lastRow - 1
            ),
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "'Tren Harian'!\$G\$2:\$G\${$lastRow}",
                null,
                $lastRow - 1
            ),
        ];

        $series = new DataSeries(
            DataSeries::TYPE_LINECHART,
            DataSeries::GROUPING_STANDARD,
            range(0, count($values) - 1),
            $labels,
            $categories,
            $values
        );

        $xAxis = new Axis;
        $xAxis->setAxisOption('textRotation', '-45');

        $chart = new Chart(
            'dailyTrendChart',
            new Title('Tren Harian: Checkpoint vs Scan vs Temuan'),
            new Legend(Legend::POSITION_BOTTOM, null, false),
            new PlotArea(null, [$series]),
            true,
            DataSeries::EMPTY_AS_ZERO,
            new Title('Tanggal'),
            new Title('Jumlah'),
            $xAxis
        );

        $chart->setTopLeftPosition('I2');
        $chart->setBottomRightPosition('P22');

        return [$chart];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = count($this->report['daily']) + 1;

                $this->applyHeaderRow($sheet, 1, 'G');
                $this->applyTableBorders($sheet, "A1:G{$lastRow}");
                $this->applyPercentageFormat($sheet, "F2:F{$lastRow}");
                $sheet->getStyle("B2:E{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G2:G{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:G{$lastRow}");
                $this->applyPrintLayout($sheet);
            },
        ];
    }
}
