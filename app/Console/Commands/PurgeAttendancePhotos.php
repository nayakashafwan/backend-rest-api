<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeAttendancePhotos extends Command
{
    protected $signature = 'attendance:purge-photos';
    protected $description = 'Hapus file foto presensi lama sesuai kebijakan retensi (PRD §9.5), data attendance tetap dipertahankan';

    public function handle(): int
    {
        $months = (int) Setting::getValue('photo_retention_months', 6);
        $cutoff = Carbon::now()->subMonths($months)->toDateString();

        $records = Attendance::where('date', '<', $cutoff)
            ->where(function ($q) {
                $q->whereNotNull('check_in_photo_path')->orWhereNotNull('check_out_photo_path');
            })
            ->get();

        $purged = 0;

        foreach ($records as $attendance) {
            if ($attendance->check_in_photo_path) {
                Storage::disk('public')->delete($attendance->check_in_photo_path);
            }
            if ($attendance->check_out_photo_path) {
                Storage::disk('public')->delete($attendance->check_out_photo_path);
            }

            // Data attendance TETAP DIPERTAHANKAN untuk audit/laporan, cuma file & hash foto yang dihapus.
            $attendance->update([
                'check_in_photo_path' => null,
                'check_in_photo_hash' => null,
                'check_out_photo_path' => null,
                'check_out_photo_hash' => null,
            ]);

            $purged++;
        }

        $this->info("Selesai. {$purged} attendance foto lebih dari {$months} bulan telah dipurge.");

        return self::SUCCESS;
    }
}