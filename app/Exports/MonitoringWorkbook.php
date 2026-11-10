<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Analysis workbook of a period: one sheet per dataset so reviewers can filter
 * and build pivot tables in Excel.
 */
class MonitoringWorkbook implements Export, WithMultipleSheets
{
    /**
     * @param  list<ReportSheet>  $sheets
     */
    public function __construct(private array $sheets) {}

    /**
     * @return list<ReportSheet>
     */
    public function sheets(): array
    {
        return $this->sheets;
    }
}
