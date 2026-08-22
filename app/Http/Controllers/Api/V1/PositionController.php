<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StorePositionRequest;
use App\Http\Requests\MasterData\UpdatePositionRequest;
use App\Models\Position;
use App\Support\ApiResponse;

class PositionController extends Controller
{
    public function index()
    {
        $positions = request()->boolean('include_inactive')
            ? Position::with('department')->orderBy('name')->get()
            : Position::where('is_active', true)->with('department')->orderBy('name')->get();

        return ApiResponse::success($positions);
    }

    public function store(StorePositionRequest $request)
    {
        $position = Position::create($request->validated());

        return ApiResponse::success($position, [], 201);
    }

    public function show(Position $position)
    {
        return ApiResponse::success($position->load('department'));
    }

    public function update(UpdatePositionRequest $request, Position $position)
    {
        $position->update($request->validated());

        return ApiResponse::success($position->fresh());
    }

    public function destroy(Position $position)
    {
        $position->update(['is_active' => false]);

        return ApiResponse::success(['message' => 'Posisi dinonaktifkan.']);
    }
}