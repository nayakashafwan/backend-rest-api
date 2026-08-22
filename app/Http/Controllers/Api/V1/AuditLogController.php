<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(HttpRequest $request)
    {
        $query = Activity::with('causer')->orderByDesc('created_at');

        if ($request->filled('subject_type')) {
            // Terima nama pendek (mis. "Schedule"), otomatis lengkapi ke namespace penuh
            $type = $request->subject_type;
            $query->where('subject_type', str_contains($type, '\\') ? $type : "App\\Models\\{$type}");
        }

        if ($request->filled('causer_id')) {
            $query->where('causer_id', $request->causer_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->paginate($request->integer('per_page', 30));

        return ApiResponse::paginated($logs);
    }
}