<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ReportExport extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id', 'report_type', 'format', 'filters', 'status', 'file_path', 'failure_reason',
    ];

    protected function casts(): array
    {
        return ['filters' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}