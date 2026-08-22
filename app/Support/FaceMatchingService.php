<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\FaceEmbedding;
use App\Models\Setting;

class FaceMatchingService
{
    /**
     * Cocokkan embedding masuk terhadap seluruh embedding aktif milik karyawan,
     * hanya dari model_version yang sama (PRD §9.2 & §9.3).
     *
     * @param  array  $incomingEmbedding  vektor embedding masuk (akan dinormalisasi L2)
     */
    public function match(Employee $employee, array $incomingEmbedding, string $modelVersion): array
    {
        $normalized = $this->normalizeL2($incomingEmbedding);

        $candidates = FaceEmbedding::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->where('model_version', $modelVersion)
            ->get();

        if ($candidates->isEmpty()) {
            return ['matched' => false, 'score' => 0.0, 'reason' => 'NO_ACTIVE_EMBEDDING'];
        }

        $bestScore = 0.0;

        foreach ($candidates as $candidate) {
            $score = $this->cosineSimilarity($normalized, $candidate->embedding);
            $bestScore = max($bestScore, $score);
        }

        $threshold = (float) Setting::getValue('face_match_threshold', 0.60);

        return [
            'matched' => $bestScore >= $threshold,
            'score' => round($bestScore, 4),
            'threshold' => $threshold,
        ];
    }

    /**
     * Cosine similarity antara 2 vektor yang SUDAH ter-normalisasi L2 = dot product.
     * (PRD §9.3: "Precompute & simpan embedding sudah ter-normalisasi agar cosine = dot product")
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            return 0.0; // dimensi beda = tidak sebanding, anggap tidak cocok
        }

        $dotProduct = 0.0;
        foreach ($a as $i => $value) {
            $dotProduct += $value * $b[$i];
        }

        return $dotProduct;
    }

    private function normalizeL2(array $vector): array
    {
        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector)));

        if ($norm == 0) {
            return $vector;
        }

        return array_map(fn ($v) => $v / $norm, $vector);
    }
}