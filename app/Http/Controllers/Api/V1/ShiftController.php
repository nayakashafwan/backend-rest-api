<?php


namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\StoreShiftRequest;
use App\Http\Requests\Schedule\UpdateShiftRequest;
use App\Models\Shift;
use App\Support\ApiResponse;

class ShiftController extends Controller
{
    public function index()
    {
        // Tampilkan semua shift aktif secara default; sertakan nonaktif hanya bila diminta eksplisit
        $shifts = request()->boolean('include_inactive')
            ? Shift::orderBy('code')->get()
            : Shift::where('is_active', true)->orderBy('code')->get();

        return ApiResponse::success($shifts);
    }

    public function store(StoreShiftRequest $request)
    {
        $shift = Shift::create($request->validated());

        return ApiResponse::success($shift, [], 201);
    }

    public function show(Shift $shift)
    {
        return ApiResponse::success($shift);
    }

    public function update(UpdateShiftRequest $request, Shift $shift)
    {
        $shift->update($request->validated());

        return ApiResponse::success($shift->fresh());
    }

    public function destroy(Shift $shift)
    {
        // Non-destruktif: nonaktifkan, jangan hapus baris.
        // shift ini kemungkinan masih dirujuk oleh schedules/rotation_pattern_days lama.
        $shift->update(['is_active' => false]);

        return ApiResponse::success(['message' => 'Shift dinonaktifkan.']);
    }
}