<?php

namespace App\Exports;

use App\Exports\Sheets\DailySheet;
use App\Exports\Sheets\IncidentSheet;
use App\Exports\Sheets\ScanDetailSheet;
use App\Exports\Sheets\SummarySheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PatrolReportExport implements WithMultipleSheets
{
    public function __construct(
        private readonly array $report,
        private readonly array $labels
    ) {}

    public function sheets(): array
    {
        return [
            new SummarySheet($this->report, $this->labels),
            new DailySheet($this->report),
            new ScanDetailSheet($this->report),
            new IncidentSheet($this->report),
        ];
    }
}
