<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ApprovalLog extends Model
{
    use HasUlids;

    public $timestamps = false; // tabel ini cuma punya created_at, tidak ada updated_at

    protected $fillable = ['request_id', 'approver_id', 'action', 'comment'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function request()
    {
        return $this->belongsTo(Request::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}