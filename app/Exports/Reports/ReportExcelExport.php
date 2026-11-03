<?php

namespace App\Exports\Reports;

use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use App\Services\Reports\ReportExportFormatter;
use App\Services\Reports\ReportQueryService;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;

class ReportExcelExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithColumnWidths, WithCustomChunkSize, WithCustomValueBinder
{
    public function __construct(
        private readonly string $report,
        private readonly array $filters,
        private readonly int $userId,
    ) {
    }

    public function query(): Builder
    {
        $user = User::query()->findOrFail($this->userId);

        return app(ReportQueryService::class)->query(
            $this->report,
            $this->filters,
            $user
        );
    }

    public function headings(): array
    {
        return ReportExportFormatter::headings($this->report);
    }

    public function map($row): array
    {
        return ReportExportFormatter::row($this->report, $row);
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function columnWidths(): array
    {
        return match ($this->report) {
            'projects' => [
                'A' => 32, 'B' => 18, 'C' => 28, 'D' => 14, 'E' => 14,
                'F' => 14, 'G' => 14, 'H' => 14, 'I' => 14, 'J' => 30,
            ],
            'employees' => [
                'A' => 28, 'B' => 22, 'C' => 16, 'D' => 18, 'E' => 16, 'F' => 16,
            ],
            'departments' => [
                'A' => 28, 'B' => 14, 'C' => 14, 'D' => 14,
                'E' => 18, 'F' => 16, 'G' => 20, 'H' => 18,
            ],
            default => [],
        };
    }

    /** Keep user-controlled labels as text, never as spreadsheet formulas. */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && preg_match('/^[\s]*[=+@\-]/u', $value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
