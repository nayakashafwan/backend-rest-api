<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class FaceEmbedding extends Model
{
    use HasUlids;

    protected $fillable = [
        'employee_id', 'embedding', 'model_version', 'dimensions',
        'quality_score', 'sample_index', 'is_active', 'enrolled_at',
    ];

    // Embedding TIDAK BOLEH pernah otomatis ikut ter-serialize ke JSON/API
    // response, sesuai PRD §9.5: "tidak pernah dikembalikan via API".
    protected $hidden = ['embedding'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'enrolled_at' => 'datetime',

            // Array embedding otomatis diubah menjadi JSON string sebelum dienkripsi
            // dan dikembalikan lagi menjadi array saat dibaca.
            'embedding' => 'encrypted:array',

            'embedding_norm' => 'float',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}