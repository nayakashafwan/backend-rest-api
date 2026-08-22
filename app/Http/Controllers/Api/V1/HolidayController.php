<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreHolidayRequest;
use App\Http\Requests\MasterData\UpdateHolidayRequest;
use App\Models\Holiday;
use App\Support\ApiResponse;

class HolidayController extends Controller
{
    public function index()
    {
        $holidays = request()->boolean('include_inactive')
            ? Holiday::withTrashed()->orderBy('date')->get()
            : Holiday::orderBy('date')->get();

        return ApiResponse::success($holidays);
    }

    public function store(StoreHolidayRequest $request)
    {
        $holiday = Holiday::create($request->validated());

        return ApiResponse::success($holiday, [], 201);
    }

    public function show(Holiday $holiday)
    {
        return ApiResponse::success($holiday);
    }

    public function update(UpdateHolidayRequest $request, Holiday $holiday)
    {
        $holiday->update($request->validated());

        return ApiResponse::success($holiday->fresh());
    }

    public function destroy(Holiday $holiday)
    {
        // Non-destruktif: soft delete bawaan Laravel (deleted_at), bukan hapus baris.
        $holiday->delete();

        return ApiResponse::success(['message' => 'Hari libur dihapus (soft delete).']);
    }
}