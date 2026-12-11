<?php

namespace App\Http\Controllers\Api;

use App\Domain\Firm\FirmService;
use App\Domain\Scheduling\AvailabilityService;
use App\Domain\Services\ServiceCatalogService;
use App\Enums\EntityStatus;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\Lawyer;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __construct(
        private readonly ServiceCatalogService $catalog,
        private readonly FirmService $firm,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        // Prefer bookable (website form); fall back to active if none flagged bookable.
        $query = Service::query()->with('category')->orderBy('name');
        $services = (clone $query)->bookable()->get();
        if ($services->isEmpty()) {
            $services = $query->active()->get();
        }

        $payload = $services->map(fn (Service $service) => [
            'id' => $service->id,
            'name' => $service->name,
            'description' => $service->description,
            'duration_minutes' => $service->duration_minutes,
            'price' => $service->price,
            'currency' => $service->currency,
            'booking_enabled' => (bool) $service->booking_enabled,
            'status' => $service->status?->value ?? (string) $service->status,
            'active' => true,
        ]);

        return response()->json(['data' => $payload]);
    }

    public function availability(Request $request, Service $service, AvailabilityService $availability): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'date' => ['required', 'date'],
            'lawyer_id' => ['nullable', 'exists:lawyers,id'],
        ]);
        $lawyer = isset($data['lawyer_id']) ? Lawyer::query()->find($data['lawyer_id']) : null;

        return response()->json([
            'data' => $availability->findSlots($service, Carbon::parse($data['date']), $lawyer),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:8'],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string'],
        ]);

        $firm = $this->firm->current();
        $service = $this->catalog->createService([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'] ?? 0,
            'currency' => $data['currency'] ?? ($firm->currency ?? 'USD'),
            'duration_minutes' => $data['duration_minutes'],
            'buffer_minutes' => $data['buffer_minutes'] ?? 0,
            'status' => $data['status'] ?? EntityStatus::Active->value,
            'booking_enabled' => true,
            'ai_enabled' => true,
        ]);

        if ($firm->isIndividualAccount()) {
            $lawyerIds = Lawyer::query()->active()->pluck('id')->map(fn ($id) => (int) $id)->all();
            $this->catalog->syncLawyers($service, $lawyerIds);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $service->id,
                'name' => $service->name,
                'description' => $service->description,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price,
                'currency' => $service->currency,
                'booking_enabled' => (bool) $service->booking_enabled,
                'status' => $service->status?->value ?? (string) $service->status,
                'active' => true,
            ],
        ], 201);
    }
}
