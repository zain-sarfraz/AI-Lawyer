<?php

namespace App\Http\Controllers\Api;

use App\Domain\Firm\FirmService;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingsApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __construct(private readonly FirmService $firm) {}

    public function show(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $firm = $this->firm->current();

        return response()->json(['data' => $this->payload($firm)]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'firm_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:64'],
            'currency' => ['required', 'string', 'max:8'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'website' => ['nullable', 'string', 'max:255'],
            'receptionist_name' => ['nullable', 'string', 'max:255'],
            'ai_greeting' => ['nullable', 'string'],
            'ai_tone' => ['nullable', 'string', 'max:255'],
            'ai_language' => ['nullable', 'string', 'max:16'],
            'slot_interval_minutes' => ['required', 'integer', 'min:5'],
            'default_duration_minutes' => ['required', 'integer', 'min:5'],
            'buffer_minutes' => ['required', 'integer', 'min:0'],
            'booking_horizon_days' => ['required', 'integer', 'min:1'],
            'cancellation_window_hours' => ['required', 'integer', 'min:0'],
            'transfer_number' => ['nullable', 'string', 'max:50'],
            'after_hours_behavior' => ['required', 'string', 'max:64'],
            'recording_enabled' => ['sometimes', 'boolean'],
        ]) + ['recording_enabled' => $request->boolean('recording_enabled')];

        $firm = $this->firm->update($data);
        Cache::forget('ai.catalog.'.$firm->id);

        return response()->json([
            'success' => true,
            'message' => 'Settings saved. Re-sync AI Receptionist on the website to push the prompt to Synthflow.',
            'data' => $this->payload($firm),
        ]);
    }

    private function payload(mixed $firm): array
    {
        return [
            'firm_name' => (string) ($firm->firm_name ?: $firm->name),
            'legal_name' => (string) ($firm->legal_name ?? ''),
            'phone' => (string) ($firm->phone ?? ''),
            'email' => (string) ($firm->email ?? ''),
            'website' => (string) ($firm->website ?? ''),
            'address' => (string) ($firm->address ?? ''),
            'timezone' => (string) ($firm->timezone ?? 'UTC'),
            'currency' => (string) ($firm->currency ?? 'USD'),
            'receptionist_name' => (string) ($firm->receptionist_name ?? 'AI Legal Assistant'),
            'ai_tone' => (string) ($firm->ai_tone ?? 'Professional'),
            'ai_language' => (string) ($firm->ai_language ?? 'en'),
            'ai_greeting' => (string) ($firm->ai_greeting ?? ''),
            'transfer_number' => (string) ($firm->transfer_number ?? ''),
            'after_hours_behavior' => (string) ($firm->after_hours_behavior ?? 'offer_callback'),
            'slot_interval_minutes' => (int) ($firm->slot_interval_minutes ?? 15),
            'default_duration_minutes' => (int) ($firm->default_duration_minutes ?? 30),
            'buffer_minutes' => (int) ($firm->buffer_minutes ?? 0),
            'booking_horizon_days' => (int) ($firm->booking_horizon_days ?? 60),
            'cancellation_window_hours' => (int) ($firm->cancellation_window_hours ?? 24),
            'recording_enabled' => (bool) ($firm->recording_enabled ?? false),
        ];
    }
}
