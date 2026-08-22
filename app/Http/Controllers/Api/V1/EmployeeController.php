<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Models\Employee;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;

class EmployeeController extends Controller
{
    public function index(HttpRequest $request)
    {
        $query = Employee::with(['department', 'position']);

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $employees = $query->orderBy('full_name')->paginate($request->integer('per_page', 20));

        return ApiResponse::paginated($employees);
    }

    public function store(StoreEmployeeRequest $request)
    {
        $employee = Employee::create($request->validated());

        return ApiResponse::success($employee, [], 201);
    }

    public function show(HttpRequest $request, string $id)
    {
        $employee = Employee::with(['department', 'position', 'primaryLocation', 'supervisor'])
            ->findOrFail($id);

        $isOwnRecord = $request->user()->employee?->id === $employee->id;

        if (! $isOwnRecord && ! $request->user()->can('employees.view')) {
            return ApiResponse::error('Anda tidak berhak melihat data ini.', 'FORBIDDEN', [], 403);
        }

        return ApiResponse::success($employee);
    }

    public function update(UpdateEmployeeRequest $request, string $id)
    {
        $employee = Employee::findOrFail($id);
        $employee->update($request->validated());

        return ApiResponse::success($employee->fresh());
    }

    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);
        $employee->delete(); // soft delete, sesuai PRD §8.1

        return ApiResponse::success(['message' => 'Karyawan berhasil dihapus.']);
    }
}