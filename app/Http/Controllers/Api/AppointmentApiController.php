<?php

namespace App\Http\Controllers\Api;

use App\Domain\Appointments\AppointmentBookingService;
use App\Domain\Appointments\ChangeAppointmentStatus;
use App\Domain\Scheduling\AvailabilityService;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Lawyer;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __construct(
        private readonly AppointmentBookingService $booking,
        private readonly AvailabilityService $availability,
        private readonly ChangeAppointmentStatus $statusChange,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $statusFilter = $request->string('status')->toString();
        if ($statusFilter === '' || $statusFilter === 'all') {
            $statusFilter = 'active';
        }

        $appointments = Appointment::query()
            ->with(['lawyer.user', 'service', 'lead', 'client', 'firm'])
            ->when($statusFilter === 'active', function ($q) {
                $q->whereNotIn('status', [
                    AppointmentStatus::Cancelled->value,
                    AppointmentStatus::Rescheduled->value,
                ]);
            })
            ->when(
                $statusFilter !== '' && $statusFilter !== 'active',
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(function (Appointment $appointment) {
                $localStart = $appointment->localStartAt();

                return [
                    'id' => $appointment->id,
                    'client_name' => $appointment->client?->name
                        ?? $appointment->lead?->name
                        ?? '—',
                    'service_name' => $appointment->service?->name ?? '—',
                    'lawyer_name' => $appointment->lawyer?->user?->name ?? '—',
                    'starts_at' => $localStart?->toIso8601String(),
                    'date' => $localStart?->format('M j, Y') ?? '—',
                    'time' => $localStart?->format('g:i A') ?? '—',
                    'status' => $appointment->status instanceof AppointmentStatus
                        ? $appointment->status->value
                        : (string) $appointment->status,
                    'source' => $appointment->source ?? 'staff',
                ];
            });

        return response()->json(['data' => $appointments]);
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'lawyer_id' => ['nullable', 'exists:lawyers,id'],
            'date' => ['required', 'date'],
        ]);
        $service = Service::query()->findOrFail($data['service_id']);
        $lawyer = isset($data['lawyer_id']) ? Lawyer::query()->find($data['lawyer_id']) : null;

        return response()->json([
            'data' => $this->availability->findSlots($service, Carbon::parse($data['date']), $lawyer),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'lawyer_id' => ['required', 'exists:lawyers,id'],
            'start_at' => ['required', 'date'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'notes' => ['nullable', 'string'],
            'source' => ['nullable', 'string'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        // Staff / mobile bookings should tag as staff (not phone_ai defaults).
        $data['source'] = $data['source'] ?? 'staff';

        $result = $this->booking->book($data);
        $status = $result->success ? 201 : ($result->code === 'BOOKING_CONFLICT' ? 409 : 422);

        return response()->json($result->toArray(), $status);
    }

    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        // Mobile "Mark complete" / status changes.
        if ($request->filled('status') && ! $request->filled('start_at')) {
            return $this->updateStatus($request, $appointment);
        }

        $data = $request->validate([
            'start_at' => ['required', 'date'],
        ]);
        $result = $this->booking->reschedule($appointment, $data['start_at']);
        $status = $result->success ? 200 : 409;

        return response()->json($result->toArray(), $status);
    }

    public function updateStatus(Request $request, Appointment $appointment): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,completed,no_show,cancelled'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $status = AppointmentStatus::from($data['status']);
        if ($status === AppointmentStatus::Cancelled) {
            $appointment = $this->booking->cancel(
                $appointment,
                $data['reason'] ?? 'Cancelled by staff',
            );
        } else {
            $appointment = $this->statusChange->execute($appointment, $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Appointment status updated.',
            'data' => $this->serialize($appointment->fresh(['lawyer.user', 'service', 'lead', 'client'])),
        ]);
    }

    public function complete(Request $request, Appointment $appointment): JsonResponse
    {
        $this->resolveApiFirmContext($request);
        $appointment = $this->statusChange->execute($appointment, AppointmentStatus::Completed);

        return response()->json([
            'success' => true,
            'message' => 'Appointment marked complete.',
            'data' => $this->serialize($appointment->fresh(['lawyer.user', 'service', 'lead', 'client'])),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate(['reason' => ['nullable', 'string']]);
        $cancelled = $this->booking->cancel($appointment, $data['reason'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Appointment cancelled.',
            'data' => $this->serialize(
                $cancelled->fresh(['lawyer.user', 'service', 'lead', 'client'])
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(?Appointment $appointment): array
    {
        if ($appointment === null) {
            return [];
        }

        $localStart = $appointment->localStartAt();

        return [
            'id' => $appointment->id,
            'client_name' => $appointment->client?->name
                ?? $appointment->lead?->name
                ?? '—',
            'service_name' => $appointment->service?->name ?? '—',
            'lawyer_name' => $appointment->lawyer?->user?->name ?? '—',
            'starts_at' => $localStart?->toIso8601String(),
            'date' => $localStart?->format('M j, Y') ?? '—',
            'time' => $localStart?->format('g:i A') ?? '—',
            'status' => $appointment->status instanceof AppointmentStatus
                ? $appointment->status->value
                : (string) $appointment->status,
            'source' => $appointment->source ?? 'staff',
        ];
    }
}
