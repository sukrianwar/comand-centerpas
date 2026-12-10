<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\FormatsReportSheet;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCharts;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SummarySheet implements FromArray, WithCharts, WithColumnWidths, WithEvents, WithStrictNullComparison, WithTitle
{
    use FormatsReportSheet;

    private array $rows = [];

    private int $summarySectionRow = 0;

    private int $summaryHeaderRow = 0;

    private int $summaryValueRow = 0;

    private int $shiftSectionRow = 0;

    private int $shiftHeaderRow = 0;

    private int $shiftStartRow = 0;

    private int $shiftEndRow = 0;

    private int $categorySectionRow = 0;

    private int $categoryHeaderRow = 0;

    private int $categoryStartRow = 0;

    private int $categoryEndRow = 0;

    private int $totalRow = 0;

    public function __construct(
        private readonly array $report,
        private readonly array $labels
    ) {
        $this->buildRows();
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 38,
            'B' => 18,
            'C' => 18,
            'D' => 18,
            'E' => 18,
            'F' => 18,
        ];
    }

    public function charts()
    {
        $charts = [];

        if ($this->shiftStartRow > 0 && $this->shiftEndRow >= $this->shiftStartRow) {
            $charts[] = $this->shiftChart();
        }

        if ($this->categoryStartRow > 0 && $this->categoryEndRow >= $this->categoryStartRow) {
            $charts[] = $this->categoryChart();
        }

        return $charts;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $this->applyTitle($sheet, 1);

                $sheet->mergeCells('B2:F2');
                $sheet->mergeCells('B3:F3');
                $sheet->mergeCells('B4:F4');
                $sheet->getStyle('A2:A4')->getFont()->setBold(true);

                $this->applySectionTitle($sheet, $this->summarySectionRow);
                $this->applyHeaderRow($sheet, $this->summaryHeaderRow);
                $sheet->getStyle("A{$this->summaryHeaderRow}:F{$this->summaryValueRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$this->summaryHeaderRow}:F{$this->summaryValueRow}")
                    ->getNumberFormat()->setFormatCode('#,##0');
                $this->applyPercentageFormat($sheet, "E{$this->summaryValueRow}");
                $sheet->getStyle("A{$this->summaryValueRow}:F{$this->summaryValueRow}")
                    ->getFont()->setBold(true)->setSize(12);
                $this->applyTableBorders($sheet, "A{$this->summaryHeaderRow}:F{$this->summaryValueRow}");

                $this->applySectionTitle($sheet, $this->shiftSectionRow);
                $this->applyHeaderRow($sheet, $this->shiftHeaderRow);

                if ($this->shiftEndRow >= $this->shiftStartRow) {
                    $this->applyTableBorders($sheet, "A{$this->shiftHeaderRow}:F{$this->shiftEndRow}");
                    $this->applyPercentageFormat($sheet, "F{$this->shiftStartRow}:F{$this->shiftEndRow}");
                    $sheet->getStyle("B{$this->shiftStartRow}:E{$this->shiftEndRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $this->applySectionTitle($sheet, $this->categorySectionRow);
                $this->applyHeaderRow($sheet, $this->categoryHeaderRow, 'B');
                $this->applyTableBorders($sheet, "A{$this->categorySectionRow}:B{$this->totalRow}");
                $sheet->getStyle("B{$this->categoryHeaderRow}:B{$this->totalRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$this->totalRow}:B{$this->totalRow}")
                    ->getFont()->setBold(true);
                $sheet->getStyle("A{$this->totalRow}:B{$this->totalRow}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE2E8F0');

                $sheet->getRowDimension($this->summarySectionRow)->setRowHeight(20);
                $sheet->getRowDimension($this->shiftSectionRow)->setRowHeight(20);
                $sheet->getRowDimension($this->categorySectionRow)->setRowHeight(20);

                $this->applyPrintLayout($sheet);
            },
        ];
    }

    private function buildRows(): void
    {
        $summary = $this->report['summary'];

        $this->rows[] = ['LAPORAN PATROLI & TEMUAN'];
        $this->rows[] = ['Periode', $this->report['range']['label']];
        $this->rows[] = ['Area', $this->labels['area']];
        $this->rows[] = ['Shift', $this->labels['shift']];

        $this->summarySectionRow = count($this->rows) + 1;
        $this->rows[] = ['RINGKASAN'];

        $this->summaryHeaderRow = count($this->rows) + 1;
        $this->rows[] = ['Total Checkpoint', 'Sudah Scan', 'Terlewat', 'Menunggu', 'Persentase Scan', 'Total Temuan'];

        $this->summaryValueRow = count($this->rows) + 1;
        $this->rows[] = [
            $summary['expected'],
            $summary['scanned'],
            $summary['missed'],
            $summary['pending'],
            $summary['percentage'],
            $summary['incidents'],
        ];

        $this->shiftSectionRow = count($this->rows) + 1;
        $this->rows[] = ['REKAP PER SHIFT'];

        $this->shiftHeaderRow = count($this->rows) + 1;
        $this->rows[] = ['Shift', 'Total Checkpoint', 'Sudah Scan', 'Terlewat', 'Menunggu', 'Persentase'];

        if ($this->report['shifts'] !== []) {
            $this->shiftStartRow = count($this->rows) + 1;

            foreach ($this->report['shifts'] as $shift) {
                $this->rows[] = [
                    $shift['name'],
                    $shift['expected'],
                    $shift['scanned'],
                    $shift['missed'],
                    $shift['pending'],
                    $shift['percentage'],
                ];
            }

            $this->shiftEndRow = count($this->rows);
        }

        $this->categorySectionRow = count($this->rows) + 1;
        $this->rows[] = ['TEMUAN PER KATEGORI'];

        $this->categoryHeaderRow = count($this->rows) + 1;
        $this->rows[] = ['Kategori', 'Jumlah'];

        if ($this->report['incidents_by_category'] !== []) {
            $this->categoryStartRow = count($this->rows) + 1;

            foreach ($this->report['incidents_by_category'] as $category) {
                $this->rows[] = [$category['category'], $category['count']];
            }

            $this->categoryEndRow = count($this->rows);
        }

        $this->totalRow = count($this->rows) + 1;
        $this->rows[] = ['Total Temuan', (int) $summary['incidents']];
    }

    private function shiftChart(): Chart
    {
        $categoryValues = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "Ringkasan!\$A\${$this->shiftStartRow}:\$A\${$this->shiftEndRow}",
                null,
                $this->shiftEndRow - $this->shiftStartRow + 1
            ),
        ];

        $dataValues = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "Ringkasan!\$F\${$this->shiftStartRow}:\$F\${$this->shiftEndRow}",
                null,
                $this->shiftEndRow - $this->shiftStartRow + 1
            ),
        ];

        $labels = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "Ringkasan!\$F\${$this->shiftHeaderRow}",
                null,
                1
            ),
        ];

        $series = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_CLUSTERED,
            range(0, count($dataValues) - 1),
            $labels,
            $categoryValues,
            $dataValues
        );
        $series->setPlotDirection(DataSeries::DIRECTION_COL);

        $chart = new Chart(
            'shiftPercentageChart',
            new Title('Persentase Scan per Shift'),
            new Legend(Legend::POSITION_RIGHT, null, false),
            new PlotArea(null, [$series]),
            true,
            DataSeries::EMPTY_AS_GAP,
            new Title('Shift'),
            new Title('Persentase (%)')
        );

        $top = max(5, $this->summarySectionRow);
        $chart->setTopLeftPosition("H{$top}");
        $chart->setBottomRightPosition('N'.($top + 18));

        return $chart;
    }

    private function categoryChart(): Chart
    {
        $categoryValues = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "Ringkasan!\$A\${$this->categoryStartRow}:\$A\${$this->categoryEndRow}",
                null,
                $this->categoryEndRow - $this->categoryStartRow + 1
            ),
        ];

        $dataValues = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "Ringkasan!\$B\${$this->categoryStartRow}:\$B\${$this->categoryEndRow}",
                null,
                $this->categoryEndRow - $this->categoryStartRow + 1
            ),
        ];

        $series = new DataSeries(
            DataSeries::TYPE_PIECHART,
            DataSeries::GROUPING_STANDARD,
            range(0, count($dataValues) - 1),
            [],
            $categoryValues,
            $dataValues
        );

        $chart = new Chart(
            'incidentCategoryChart',
            new Title('Temuan per Kategori'),
            new Legend(Legend::POSITION_RIGHT, null, false),
            new PlotArea(null, [$series])
        );

        $top = max(27, $this->totalRow + 2);
        $chart->setTopLeftPosition("H{$top}");
        $chart->setBottomRightPosition('N'.($top + 18));

        return $chart;
    }
}
