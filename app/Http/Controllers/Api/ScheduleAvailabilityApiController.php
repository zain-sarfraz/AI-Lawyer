<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Firm\FirmContext;
use App\Domain\Scheduling\AvailabilityService;
use App\Domain\Scheduling\LawyerAvailabilityService;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\Lawyer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleAvailabilityApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __construct(
        private readonly LawyerAvailabilityService $availabilityEditor,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $user = $request->user();
        abort_unless($user, 401);

        $lawyer = $this->resolveLawyer($request, $user);
        abort_unless($lawyer, 404, 'No lawyer profile found.');

        return response()->json([
            'lawyer_id' => $lawyer->id,
            'slot_minutes' => AvailabilityService::slotMinutesFor(),
            'days' => $this->availabilityEditor->weekFormState($lawyer),
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $user = $request->user();
        abort_unless($user, 401);

        $data = $request->validate([
            'lawyer_id' => ['nullable', 'integer', 'exists:lawyers,id'],
            'days' => ['required', 'array', 'min:7', 'max:7'],
            'days.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'days.*.enabled' => ['nullable', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
        ]);

        $lawyer = $this->resolveLawyer($request, $user, isset($data['lawyer_id']) ? (int) $data['lawyer_id'] : null);
        abort_unless($lawyer, 404, 'No lawyer profile found.');

        $days = collect($data['days'])->map(function (array $day) {
            $day['enabled'] = filter_var($day['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

            return $day;
        })->all();

        $this->availabilityEditor->syncWeekly($lawyer, $days);

        return response()->json([
            'message' => 'Availability saved.',
            'lawyer_id' => $lawyer->id,
            'slot_minutes' => AvailabilityService::slotMinutesFor(),
            'days' => $this->availabilityEditor->weekFormState($lawyer),
        ]);
    }

    private function resolveLawyer(Request $request, mixed $user, ?int $requestedId = null): ?Lawyer
    {
        $restrictedLawyerId = app(FirmContext::class)->restrictedLawyerId();

        if ($restrictedLawyerId !== null) {
            return Lawyer::query()->with('user')->find($restrictedLawyerId);
        }

        if ($user->hasRole('Lawyer') || $user->isIndividual()) {
            $own = Lawyer::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if (! $own) {
                $own = Lawyer::withoutGlobalScopes()->create([
                    'user_id' => $user->id,
                    'firm_id' => $user->firm_id,
                    'title' => $user->isIndividual() ? 'Individual Lawyer' : 'Lawyer',
                    'status' => 'active',
                    'country' => null,
                    'specialties' => [],
                ]);
            }

            return $own;
        }

        if ($requestedId) {
            return Lawyer::query()->with('user')->find($requestedId);
        }

        return Lawyer::query()->with('user')->active()->orderBy('id')->first();
    }
}
