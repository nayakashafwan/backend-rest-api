<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\FaceEmbedding;
use Illuminate\Support\Facades\DB;

class FaceEnrollmentService
{
    const MIN_QUALITY_SCORE = 0.80;

    /**
     * @throws \RuntimeException jika consent belum ada atau sampel kualitas rendah
     */
    public function enroll(Employee $employee, string $modelVersion, int $dimensions, array $samples): array
    {
        if (! $employee->hasBiometricConsent()) {
            throw new \RuntimeException('CONSENT_REQUIRED');
        }

        $rejected = [];
        $validSamples = [];

        foreach ($samples as $index => $sample) {
            if ($sample['quality_score'] < self::MIN_QUALITY_SCORE) {
                $rejected[] = $index;
                continue;
            }
            $validSamples[] = $sample;
        }

        if (empty($validSamples)) {
            throw new \RuntimeException('LOW_QUALITY_SAMPLE');
        }

        DB::transaction(function () use ($employee, $modelVersion, $dimensions, $validSamples) {
            $startIndex = FaceEmbedding::where('employee_id', $employee->id)
                ->where('model_version', $modelVersion)
                ->max('sample_index');

            $startIndex = is_null($startIndex) ? 0 : $startIndex + 1;

            foreach ($validSamples as $i => $sample) {
                FaceEmbedding::create([
                    'employee_id' => $employee->id,
                    'embedding' => $this->normalizeL2($sample['embedding']),
                    'model_version' => $modelVersion,
                    'dimensions' => $dimensions,
                    'embedding_norm' => 1.0, // sudah dinormalisasi, norm = 1
                    'quality_score' => $sample['quality_score'],
                    'sample_index' => $startIndex + $i,
                    'is_active' => true,
                    'enrolled_at' => now(),
                ]);
            }

            $employee->update(['face_enrolled_at' => now()]);
        });

        return [
            'accepted' => count($validSamples),
            'rejected' => count($rejected),
        ];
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