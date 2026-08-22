<?php

namespace App\Jobs;

use App\Exports\AttendanceReportExport;
use App\Models\ReportExport;
use App\Models\User;
use App\Support\NotificationDispatcher;
use App\Support\ReportQueryBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ProcessReportExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $reportExportId)
    {
    }

    public function handle(ReportQueryBuilder $reportBuilder, NotificationDispatcher $notifier): void
    {
        
        $export = ReportExport::find($this->reportExportId);
        

        if (! $export) {
            return;
        }

        try {
            $user = User::find($export->user_id);
            $filters = $export->filters ?? [];

            $data = $export->report_type === 'attendance'
                ? $this->transformAttendance($reportBuilder->attendanceRows($user, $filters))
                : collect([$this->transformSummary($reportBuilder->summaryRow($user, $filters))]);

            $filename = sprintf('%s_%s_%s.%s', $export->report_type, $export->id, now()->format('YmdHis'), $export->format);
            $relativePath = 'exports/'.$filename;

            if ($export->format === 'xlsx') {
                Excel::store(new AttendanceReportExport($data), $relativePath, 'local');
            } else {
                $pdf = Pdf::loadView('exports.report-pdf', ['rows' => $data, 'type' => $export->report_type]);
                Storage::disk('local')->put($relativePath, $pdf->output());
            }

            $export->update(['status' => 'completed', 'file_path' => $relativePath]);
        } catch (\Throwable $e) {
            $export->update(['status' => 'failed', 'failure_reason' => $e->getMessage()]);
        }
    }

    private function transformAttendance($rows)
    {
        return $rows->map(fn ($r) => [
            $r->nip, $r->full_name, $r->total_present, $r->total_late, $r->total_absent,
            $r->total_leave, $r->total_sick, $r->total_wfh,
            $r->total_late_minutes, $r->total_overtime_minutes, $r->total_work_minutes,
        ]);
    }

    private function transformSummary($row)
    {
        return [
            'Total Karyawan' => $row->total_employees,
            'Hadir' => $row->total_present,
            'Telat' => $row->total_late,
            'Absen' => $row->total_absent,
            'Cuti' => $row->total_leave,
            'Sakit' => $row->total_sick,
            'Total Menit Telat' => $row->total_late_minutes,
            'Total Menit Lembur' => $row->total_overtime_minutes,
        ];
    }
}