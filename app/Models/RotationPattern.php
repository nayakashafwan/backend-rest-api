<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RotationPattern extends Model
{
    use HasUlids;

    protected $fillable = [
        'code', 'name', 'cycle_length_days', 'reference_date',
        'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'reference_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function days()
    {
        return $this->hasMany(RotationPatternDay::class)->orderBy('day_index');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}