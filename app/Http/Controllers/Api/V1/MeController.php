<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateMeRequest;
use App\Http\Resources\MeResource;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Storage;

class MeController extends Controller
{
    public function show(HttpRequest $request)
    {
        $user = $request->user()->load('employee.department', 'employee.position');

        return ApiResponse::success(new MeResource($user));
    }

    public function update(UpdateMeRequest $request)
    {
        $user = $request->user();
        $employee = $user->employee;

        if ($employee) {
            $employee->fill($request->only(['phone', 'address']));
            $employee->save();
        }

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = Storage::url($path);
            $user->save();
        }

        $user->load('employee.department', 'employee.position');

        return ApiResponse::success(new MeResource($user));
    }
}