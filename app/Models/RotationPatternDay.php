<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RotationPatternDay extends Model
{
    use HasUlids;

    protected $fillable = ['rotation_pattern_id', 'day_index', 'shift_id'];

    public function rotationPattern()
    {
        return $this->belongsTo(RotationPattern::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }
}