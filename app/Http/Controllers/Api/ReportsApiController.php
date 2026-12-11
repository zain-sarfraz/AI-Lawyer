<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Call;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;

class ReportsApiController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $weekStart = now()->startOfWeek();
        $calls = Call::query()->where('started_at', '>=', $weekStart)->get(['id', 'duration_seconds']);
        $avgMinutes = $calls->avg('duration_seconds');

        return response()->json([
            'calls_this_week' => $calls->count(),
            'appointments_this_week' => Appointment::query()
                ->where('start_at', '>=', $weekStart)
                ->count(),
            'leads_converted' => Lead::query()
                ->where('status', 'converted')
                ->where('updated_at', '>=', $weekStart)
                ->count(),
            'avg_call_minutes' => $avgMinutes
                ? round(((float) $avgMinutes) / 60, 1)
                : 0,
            'today' => [
                'leads' => Lead::query()->whereDate('created_at', now()->toDateString())->count(),
                'calls' => Call::query()->whereDate('started_at', now()->toDateString())->count(),
                'appointments' => Appointment::query()->whereDate('start_at', now()->toDateString())->count(),
                'conversions' => Lead::query()
                    ->where('status', 'converted')
                    ->whereDate('updated_at', now()->toDateString())
                    ->count(),
            ],
        ]);
    }
}
