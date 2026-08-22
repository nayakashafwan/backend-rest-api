<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\UpdateSettingsRequest;
use App\Models\Setting;
use App\Support\ApiResponse;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->map(function ($setting) {
            return [
                'key' => $setting->key,
                'value' => Setting::getValue($setting->key),
                'type' => $setting->type,
                'description' => $setting->description,
            ];
        });

        return ApiResponse::success($settings);
    }

    public function update(UpdateSettingsRequest $request)
    {
        foreach ($request->settings as $item) {
            $setting = Setting::find($item['key']);

            // Hanya izinkan update key yang sudah terdaftar (bukan bikin key baru sembarangan)
            if (! $setting) {
                continue;
            }

            $setting->update(['value' => (string) $item['value']]);
        }

        $updated = Setting::all()->map(fn ($s) => [
            'key' => $s->key,
            'value' => Setting::getValue($s->key),
            'type' => $s->type,
        ]);

        return ApiResponse::success($updated);
    }
}