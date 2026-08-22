<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RequestAttachment extends Model
{
    use HasUlids;

    protected $fillable = ['request_id', 'file_path', 'original_name', 'mime_type', 'size_bytes'];

    public function request()
    {
        return $this->belongsTo(Request::class);
    }
}