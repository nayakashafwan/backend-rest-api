<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterDeviceRequest;
use App\Support\ApiResponse;
use Illuminate\Http\Request as HttpRequest;

class DeviceTokenController extends Controller
{
    /**
     * Menyimpan atau memperbarui FCM Device Token milik user.
     *
     * updateOrCreate digunakan agar ketika device yang sama login kembali,
     * tidak membuat data baru, melainkan memperbarui data yang sudah ada.
     */
    public function store(RegisterDeviceRequest $request)
    {
        // Ambil user yang sedang login berdasarkan Sanctum Token
        $user = $request->user();

        // Simpan atau update device berdasarkan token FCM
        $device = $user->deviceTokens()->updateOrCreate(
            [
                // Token FCM dijadikan acuan pencarian
                'token' => $request->token,
            ],
            [
                // Data akan diperbarui jika token sudah ada
                'platform' => $request->platform,
                'device_model' => $request->device_model,
                'app_version' => $request->app_version,
                'last_used_at' => now(),
                'revoked_at' => null, // Aktif kembali jika sebelumnya pernah di-revoke
            ]
        );

        // Response berhasil
        return ApiResponse::success([
            'id' => $device->id,
            'platform' => $device->platform,
        ], [], 201);
    }

    /**
     * Revoke (menonaktifkan) device berdasarkan FCM Token.
     *
     * Tidak menghapus data device dari database,
     * hanya mengisi revoked_at sebagai tanda device sudah logout.
     */
    public function destroy(HttpRequest $request, string $token)
    {
        // Cari device milik user yang sedang login berdasarkan token FCM
        $device = $request->user()
            ->deviceTokens()
            ->where('token', $token)
            ->firstOrFail();

        // Tandai device sebagai sudah di-revoke
        $device->update([
            'revoked_at' => now(),
        ]);

        // Response berhasil
        return ApiResponse::success([
            'message' => 'Device berhasil di-revoke.',
        ]);
    }
}