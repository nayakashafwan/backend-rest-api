<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Location;
use App\Models\Position;
use App\Support\ApiResponse;

class MasterDataController extends Controller
{
    public function departments()
    {
        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'parent_id']);

        return ApiResponse::success($departments);
    }

    public function positions()
    {
        $positions = Position::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'department_id', 'level']);

        return ApiResponse::success($positions);
    }

    public function locations()
    {
        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'address', 'latitude', 'longitude', 'radius_meters', 'timezone']);

        return ApiResponse::success($locations);
    }

    // Method shifts() dipindahkan ke ShiftController::index()
    // karena kebutuhan M4 butuh CRUD penuh (create/update/nonaktifkan shift),
    // bukan cuma daftar read-only seperti master data lain di controller ini.
}