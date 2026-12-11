<?php

namespace App\Http\Controllers\Api;

use App\Domain\Integrations\FineTunerService;
use App\Domain\Scheduling\FirmTime;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Call;
use App\Models\Lead;
use App\Models\LegalCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __invoke(Request $request, FineTunerService $fineTuner, FirmTime $firmTime): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $user = $request->user()?->loadMissing('firm');
        abort_unless($user, 401);

        $hour = (int) now()->format('G');
        $partOfDay = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        $firm = $user->firm;
        $localNow = $firmTime->now($firm);
        $today = $localNow->toDateString();
        $todayBounds = $firmTime->utcDayBounds($today, $firm);

        $voice = $fineTuner->localStatus();
        $agentName = is_string($voice['agents'][0]['name'] ?? null)
            ? $voice['agents'][0]['name']
            : ($voice['model_id'] ? 'Synthflow Agent' : null);

        return response()->json([
            'greeting' => "{$partOfDay}, {$user->name}",
            'leads_today' => Lead::query()->whereDate('created_at', $today)->count(),
            'appointments_today' => Appointment::query()
                ->whereBetween('start_at', $todayBounds)
                ->whereIn('status', AppointmentStatus::blockingValues())
                ->count(),
            'calls_today' => Call::query()->whereDate('started_at', $today)->count(),
            'open_cases' => LegalCase::query()
                ->whereNotIn('status', ['closed', 'archived', 'won', 'lost'])
                ->count(),
            'voice_connected' => (bool) ($voice['connected'] ?? false),
            'voice_number' => $voice['phone_number'] ?? $firm?->twilio_phone_number,
            'agent_name' => $agentName,
        ]);
    }
}
