<?php

namespace App\Console\Commands;

use App\Models\FaceEmbedding;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PurgeInactiveEmbeddings extends Command
{
    protected $signature = 'face:purge-inactive-embeddings';
    protected $description = 'Hapus permanen embedding wajah yang sudah nonaktif melewati masa tenggang (PRD §9.5)';

    public function handle(): int
    {
        $graceDays = (int) Setting::getValue('embedding_purge_grace_days', 30);
        $cutoff = Carbon::now()->subDays($graceDays);

        $count = FaceEmbedding::where('is_active', false)
            ->where('updated_at', '<', $cutoff)
            ->count();

        FaceEmbedding::where('is_active', false)
            ->where('updated_at', '<', $cutoff)
            ->delete();

        $this->info("Selesai. {$count} embedding nonaktif (lebih dari {$graceDays} hari) telah dihapus permanen.");

        return self::SUCCESS;
    }
}