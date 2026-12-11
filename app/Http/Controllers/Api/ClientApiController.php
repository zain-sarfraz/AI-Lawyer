<?php

namespace App\Http\Controllers\Api;

use App\Domain\CRM\ClientService;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __construct(private readonly ClientService $clients) {}

    public function index(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $query = Client::query()
            ->with(['services'])
            ->withCount('appointments')
            ->latest('id');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('name', 'like', $term)
                    ->orWhere('client_number', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $status = strtolower($request->string('status')->toString());
            if (in_array($status, ['active', 'inactive'], true)) {
                $query->where('status', $status);
            } elseif ($status === 'archived') {
                $query->where('status', 'inactive');
            }
        }

        $clients = $query->limit(100)->get()->map(fn (Client $client) => $this->serialize($client));

        return response()->json(['data' => $clients]);
    }

    public function updateStatus(Request $request, Client $client): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $updated = $this->clients->updateStatus($client, $data['status']);

        return response()->json([
            'success' => true,
            'message' => $data['status'] === 'inactive'
                ? 'Client archived.'
                : 'Client restored to active.',
            'data' => $this->serialize($updated->loadCount('appointments')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Client $client): array
    {
        $status = $client->status?->value ?? (string) $client->status;

        return [
            'id' => $client->id,
            'name' => $client->name,
            'client_number' => $client->client_number,
            'phone' => $client->phone,
            'email' => $client->email,
            'status' => $status,
            'appointments_count' => (int) ($client->appointments_count ?? $client->appointments()->count()),
            'notes' => $client->notes,
            'services' => $client->relationLoaded('services')
                ? $client->services->pluck('name')->values()->all()
                : [],
        ];
    }
}
