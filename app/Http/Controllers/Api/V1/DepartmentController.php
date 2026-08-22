<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreDepartmentRequest;
use App\Http\Requests\MasterData\UpdateDepartmentRequest;
use App\Models\Department;
use App\Support\ApiResponse;

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = request()->boolean('include_inactive')
            ? Department::with('parent')->orderBy('name')->get()
            : Department::where('is_active', true)->with('parent')->orderBy('name')->get();

        return ApiResponse::success($departments);
    }

    public function store(StoreDepartmentRequest $request)
    {
        $department = Department::create($request->validated());

        return ApiResponse::success($department, [], 201);
    }

    public function show(Department $department)
    {
        return ApiResponse::success($department->load('parent', 'children'));
    }

    public function update(UpdateDepartmentRequest $request, Department $department)
    {
        $department->update($request->validated());

        return ApiResponse::success($department->fresh());
    }

    public function destroy(Department $department)
    {
        // Non-destruktif: nonaktifkan, jangan hapus baris (masih dirujuk employees/positions).
        $department->update(['is_active' => false]);

        return ApiResponse::success(['message' => 'Departemen dinonaktifkan.']);
    }
}