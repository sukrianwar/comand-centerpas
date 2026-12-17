<?php

namespace App\Exports;

use App\Exports\Sheets\TankInspectionAnswerSheet;
use App\Exports\Sheets\TankInspectionSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TankInspectionExport implements WithMultipleSheets
{
    public function __construct(private readonly Collection $inspections) {}

    public function sheets(): array
    {
        return [
            new TankInspectionSheet($this->inspections),
            new TankInspectionAnswerSheet($this->inspections),
        ];
    }
}
