<?php


namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\StoreRotationPatternRequest;
use App\Http\Requests\Schedule\UpdateRotationPatternRequest;
use App\Models\RotationPattern;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\DB;

class RotationPatternController extends Controller
{
    public function index()
    {
        $patterns = request()->boolean('include_inactive')
            ? RotationPattern::with('days.shift')->orderBy('code')->get()
            : RotationPattern::where('is_active', true)->with('days.shift')->orderBy('code')->get();

        return ApiResponse::success($patterns);
    }

    public function store(StoreRotationPatternRequest $request)
    {
        $pattern = DB::transaction(function () use ($request) {
            $pattern = RotationPattern::create($request->safe()->except('days'));

            foreach ($request->input('days') as $day) {
                $pattern->days()->create([
                    'day_index' => $day['day_index'],
                    'shift_id' => $day['shift_id'],
                ]);
            }

            return $pattern;
        });

        return ApiResponse::success($pattern->load('days.shift'), [], 201);
    }

    public function show(RotationPattern $rotationPattern)
    {
        return ApiResponse::success($rotationPattern->load('days.shift'));
    }

    public function update(UpdateRotationPatternRequest $request, RotationPattern $rotationPattern)
    {
        DB::transaction(function () use ($request, $rotationPattern) {
            $rotationPattern->update($request->safe()->except('days'));

            // Ganti seluruh daftar hari HANYA bila field 'days' dikirim di request.
            // Ini master data konfigurasi (bukan data presensi/riwayat), jadi replace aman
            // dan tidak melanggar prinsip non-destruktif untuk data transaksional.
            if ($request->has('days')) {
                $rotationPattern->days()->delete();

                foreach ($request->input('days') as $day) {
                    $rotationPattern->days()->create([
                        'day_index' => $day['day_index'],
                        'shift_id' => $day['shift_id'],
                    ]);
                }
            }
        });

        return ApiResponse::success($rotationPattern->fresh()->load('days.shift'));
    }

    public function destroy(RotationPattern $rotationPattern)
    {
        // Non-destruktif: nonaktifkan, jangan hapus baris atau rotation_pattern_days-nya.
        // Karyawan yang masih rotation_pattern_id ke pattern ini tetap aman merujuknya untuk riwayat.
        $rotationPattern->update(['is_active' => false]);

        return ApiResponse::success(['message' => 'Rotation pattern dinonaktifkan.']);
    }
}