<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class CarWashReportExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private readonly string $title,
        private readonly array $headers,
        private readonly array $rows
    ) {}

    public function array(): array
    {
        return array_map(
            fn (array $row): array => array_map($this->sanitizeCell(...), $row),
            $this->rows
        );
    }

    public function headings(): array
    {
        return array_map($this->sanitizeCell(...), $this->headers);
    }

    public function title(): string
    {
        return substr($this->title, 0, 31);
    }

    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || $value === '-') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1 && ! is_numeric($value)) {
            return "'" . $value;
        }

        return $value;
    }
}
