<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Firm\FirmContext;
use App\Domain\Scheduling\AvailabilityService;
use App\Domain\Scheduling\LawyerAvailabilityService;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Holiday;
use App\Models\Lawyer;
use App\Models\ScheduleBreak;
use App\Models\Service;
use App\Models\WorkingHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class ScheduleController extends Controller implements HasMiddleware
{
    public function __construct(
        private readonly LawyerAvailabilityService $availabilityEditor,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:schedules.manage', only: [
                'storeWorkingHour',
                'storeHoliday',
                'availability',
                'syncAvailability',
            ]),
        ];
    }

    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()?->can('schedules.manage') || auth()->user()?->can('appointments.view'),
            403,
        );

        $user = auth()->user();
        if ($user && ($user->hasRole('Lawyer') || $user->isIndividual())) {
            $existingLawyer = Lawyer::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if (! $existingLawyer) {
                Lawyer::withoutGlobalScopes()->create([
                    'user_id' => $user->id,
                    'firm_id' => $user->firm_id,
                    'title' => $user->isIndividual() ? 'Individual Lawyer' : 'Lawyer',
                    'status' => 'active',
                    'country' => null,
                    'specialties' => [],
                ]);
            }
        }

        $lawyers = Lawyer::query()->with('user')->active()->orderBy('id')->get();
        if ($lawyers->isEmpty() && $user) {
            $lawyers = Lawyer::withoutGlobalScopes()->where('user_id', $user->id)->with('user')->get();
        }
        $services = Service::query()->active()->orderBy('name')->get();

        $tones = ['mint', 'blue', 'violet', 'amber', 'rose'];
        $firmNow = app(\App\Domain\Scheduling\FirmTime::class)->now();
        // Show every appointment (pending, completed, cancelled, …) with its status.
        $appointments = Appointment::query()
            ->with(['firm', 'lawyer.user', 'service', 'client', 'lead'])
            ->where('start_at', '>=', now()->subMonths(2)->startOfDay())
            ->where('start_at', '<=', now()->addMonths(4)->endOfDay())
            ->orderBy('start_at')
            ->get()
            ->map(function (Appointment $appointment) use ($tones) {
                $status = $appointment->status?->value ?? (string) $appointment->status;
                $localStart = $appointment->localStartAt();
                $localEnd = $appointment->localEndAt();

                return [
                    'id' => $appointment->id,
                    'title' => $appointment->client?->name
                        ?: $appointment->lead?->name
                        ?: $appointment->lead?->phone
                        ?: 'Appointment',
                    'start' => $localStart?->toIso8601String(),
                    'end' => $localEnd?->toIso8601String(),
                    'date' => $localStart?->toDateString(),
                    'time' => $localStart?->format('g:i A'),
                    'status' => $status,
                    'status_label' => str_replace('_', ' ', $status),
                    'service_id' => $appointment->service_id,
                    'service' => $appointment->service?->name,
                    'lawyer_id' => $appointment->lawyer_id,
                    'lawyer' => $appointment->lawyer?->displayName(),
                    'tone' => $tones[(int) $appointment->lawyer_id % count($tones)],
                    'is_completed' => $status === AppointmentStatus::Completed->value,
                ];
            })
            ->values();

        $hideLawyerFilter = $user && ($user->hasRole('Lawyer') || $user->isIndividual());

        return view('admin.schedule.index', [
            'lawyers' => $lawyers,
            'services' => $services,
            'appointments' => $appointments,
            'hideLawyerFilter' => $hideLawyerFilter,
            'workingHours' => WorkingHour::query()->with('lawyer.user')->orderBy('day_of_week')->get(),
            'breaks' => ScheduleBreak::query()->with('lawyer.user')->orderBy('day_of_week')->get(),
            'holidays' => Holiday::query()->orderBy('date')->get(),
            'filters' => [
                'view' => $request->string('view')->toString() ?: 'week',
                'date' => $request->string('date')->toString() ?: $firmNow->toDateString(),
                'service_id' => $request->input('service_id'),
                'lawyer_id' => $request->input('lawyer_id'),
            ],
        ]);
    }

    public function storeWorkingHour(Request $request): RedirectResponse
    {
        $this->authorize('create', WorkingHour::class);

        $data = $request->validate([
            'lawyer_id' => ['nullable', 'exists:lawyers,id'],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required'],
            'end_time' => ['required'],
        ]);
        $restrictedLawyerId = app(FirmContext::class)->restrictedLawyerId();
        if ($restrictedLawyerId !== null) {
            $data['lawyer_id'] = $restrictedLawyerId;
        }
        WorkingHour::query()->create($data + ['status' => 'active']);

        return back()->with('success', 'Working hours saved.');
    }

    public function availability(Request $request): View
    {
        $this->authorize('create', WorkingHour::class);

        $user = auth()->user();
        if ($user && ($user->hasRole('Lawyer') || $user->isIndividual())) {
            $existingLawyer = Lawyer::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if (! $existingLawyer) {
                $existingLawyer = Lawyer::withoutGlobalScopes()->create([
                    'user_id' => $user->id,
                    'firm_id' => $user->firm_id,
                    'title' => $user->isIndividual() ? 'Individual Lawyer' : 'Lawyer',
                    'status' => 'active',
                    'country' => null,
                    'specialties' => [],
                ]);
            }
        }

        $restrictedLawyerId = app(FirmContext::class)->restrictedLawyerId();
        $lawyers = Lawyer::query()->with('user')->active()->orderBy('id')->get();
        if ($lawyers->isEmpty() && $user) {
            $lawyers = Lawyer::withoutGlobalScopes()->where('user_id', $user->id)->with('user')->get();
        }

        $selectedId = $restrictedLawyerId
            ?? (int) ($request->integer('lawyer_id') ?: ($lawyers->first()?->id ?? 0));

        if ($restrictedLawyerId !== null) {
            $selectedId = $restrictedLawyerId;
        }

        $lawyer = $lawyers->firstWhere('id', $selectedId) ?: $lawyers->first();
        abort_unless($lawyer, 404, 'No lawyer profile found.');

        return view('admin.schedule.availability', [
            'lawyers' => $lawyers,
            'lawyer' => $lawyer,
            'week' => $this->availabilityEditor->weekFormState($lawyer),
            'slotMinutes' => AvailabilityService::slotMinutesFor(),
            'restricted' => $restrictedLawyerId !== null,
        ]);
    }

    public function syncAvailability(Request $request): RedirectResponse
    {
        $this->authorize('create', WorkingHour::class);

        $data = $request->validate([
            'lawyer_id' => ['required', 'exists:lawyers,id'],
            'days' => ['required', 'array'],
            'days.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'days.*.enabled' => ['nullable', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
        ]);

        $restrictedLawyerId = app(FirmContext::class)->restrictedLawyerId();
        if ($restrictedLawyerId !== null) {
            $data['lawyer_id'] = $restrictedLawyerId;
        }

        $lawyer = Lawyer::query()->findOrFail($data['lawyer_id']);
        $days = collect($data['days'])->map(function (array $day) {
            $day['enabled'] = filter_var($day['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

            return $day;
        })->all();

        $this->availabilityEditor->syncWeekly($lawyer, $days);

        return redirect()
            ->route('schedule.availability', ['lawyer_id' => $lawyer->id])
            ->with('success', 'Availability saved. Callers will only see these days and 30-minute slots.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $this->authorize('create', Holiday::class);

        $data = $request->validate([
            'date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        Holiday::query()->updateOrCreate(
            ['firm_id' => app(FirmContext::class)->id(), 'date' => $data['date']],
            $data + ['status' => 'active'],
        );

        return back()->with('success', 'Holiday saved.');
    }
}
