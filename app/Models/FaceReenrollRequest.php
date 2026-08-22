<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class FaceReenrollRequest extends Model
{
    use HasUlids;

    protected $fillable = ['employee_id', 'reason', 'model_version', 'status', 'approved_by', 'approved_at', 'rejection_reason'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}