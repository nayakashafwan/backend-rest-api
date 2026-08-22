<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreLocationRequest;
use App\Http\Requests\MasterData\UpdateLocationRequest;
use App\Models\Location;
use App\Support\ApiResponse;

class LocationController extends Controller
{
    public function index()
    {
        $locations = request()->boolean('include_inactive')
            ? Location::orderBy('name')->get()
            : Location::where('is_active', true)->orderBy('name')->get();

        return ApiResponse::success($locations);
    }

    public function store(StoreLocationRequest $request)
    {
        $location = Location::create($request->validated());

        return ApiResponse::success($location, [], 201);
    }

    public function show(Location $location)
    {
        return ApiResponse::success($location);
    }

    public function update(UpdateLocationRequest $request, Location $location)
    {
        $location->update($request->validated());

        return ApiResponse::success($location->fresh());
    }

    public function destroy(Location $location)
    {
        $location->update(['is_active' => false]);

        return ApiResponse::success(['message' => 'Lokasi dinonaktifkan.']);
    }
}