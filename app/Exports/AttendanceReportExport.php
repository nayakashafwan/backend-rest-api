<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AttendanceReportExport implements FromCollection, WithHeadings
{
    public function __construct(private Collection $rows)
    {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'NIP', 'Nama', 'Hadir', 'Telat', 'Absen', 'Cuti', 'Sakit', 'WFH',
            'Total Menit Telat', 'Total Menit Lembur', 'Total Menit Kerja',
        ];
    }
}