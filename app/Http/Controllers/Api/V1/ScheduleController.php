<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Schedule\UpdateScheduleRequest;
use App\Http\Requests\Schedule\GenerateSchedulesRequest;
use App\Jobs\GenerateSchedulesJob;
use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Policies\SchedulePolicy;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request as HttpRequest;

class ScheduleController extends Controller
{
    public function me(HttpRequest $request)
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return ApiResponse::error('Akun Anda tidak terhubung ke data karyawan.', 'NOT_FOUND', [], 422);
        }

        $query = Schedule::with(['shift', 'location'])
            ->where('employee_id', $employee->id);

        $this->applyDateRange($query, $request);

        $schedules = $query->orderBy('date')->get();

        return ApiResponse::success($schedules);
    }

    public function index(HttpRequest $request)
    {
        $user = $request->user();
        $scope = app(SchedulePolicy::class)->scopeFor($user);

        $query = Schedule::with(['shift', 'location', 'employee']);

        if ($scope === 'team') {
            $subordinateIds = $user->employee?->subordinates()->pluck('id') ?? collect();
            $query->whereIn('employee_id', $subordinateIds->push($user->employee?->id));
        } elseif ($scope === 'own') {
            $query->where('employee_id', $user->employee?->id);
        }
        // scope === 'all' → tanpa filter tambahan employee_id

        if ($request->filled('employee_id') && $scope !== 'own') {
            // izinkan filter tambahan per-karyawan untuk supervisor/HR, tapi tetap dalam batas scope di atas
            $query->where('employee_id', $request->employee_id);
        }

        $this->applyDateRange($query, $request);

        $schedules = $query->orderBy('date')->paginate($request->integer('per_page', 31));

        return ApiResponse::paginated($schedules);
    }

    private function applyDateRange($query, HttpRequest $request): void
    {
        $from = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->toDateString()
            : Carbon::now()->startOfMonth()->toDateString();

        $to = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->toDateString()
            : Carbon::now()->endOfMonth()->toDateString();

        $query->whereBetween('date', [$from, $to]);
    }

    public function generate(GenerateSchedulesRequest $request)
{
    GenerateSchedulesJob::dispatch(
    $request->date_from,
    $request->date_to,
    $request->input('employee_ids'),
);

    return ApiResponse::success([
        'message' => 'Proses generate jadwal telah dimasukkan ke antrian.',
    ], [], 202);
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule)
   {
    $before = $schedule->only(['shift_id', 'location_id', 'is_holiday', 'is_overridden', 'override_reason']);

    $schedule->update([
        ...$request->safe()->except('override_reason'),
        'is_overridden' => true,
        'override_reason' => $request->override_reason,
        'generated_by' => 'manual',
    ]);

    activity()
        ->causedBy($request->user())
        ->performedOn($schedule)
        ->withProperties(['before' => $before, 'after' => $schedule->only(['shift_id', 'location_id', 'is_holiday', 'is_overridden', 'override_reason'])])
        ->log('schedule-overridden');

    return ApiResponse::success($schedule->fresh()->load(['shift', 'location']));
}
}