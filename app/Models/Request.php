<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Request extends Model
{
    use HasUlids;

    protected $table = 'requests';

    protected $fillable = [
        'employee_id', 'type', 'start_date', 'end_date', 'start_time', 'end_time',
        'reason', 'status', 'current_approver_id', 'target_employee_id', 'metadata',
        'submitted_at', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function targetEmployee()
    {
        return $this->belongsTo(Employee::class, 'target_employee_id');
    }

    public function currentApprover()
   {
    return $this->belongsTo(Employee::class, 'current_approver_id');
   }

    public function attachments()
    {
        return $this->hasMany(RequestAttachment::class);
    }

    public function approvalLogs()
    {
        return $this->hasMany(ApprovalLog::class)->orderBy('created_at');
    }
}