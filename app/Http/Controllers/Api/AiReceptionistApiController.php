<?php

namespace App\Http\Controllers\Api;

use App\Domain\AI\AiReceptionistService;
use App\Domain\Firm\FirmService;
use App\Domain\Integrations\FineTunerService;
use App\Domain\Integrations\TelnyxService;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Call;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AiReceptionistApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __construct(
        private readonly FirmService $firm,
        private readonly AiReceptionistService $receptionist,
        private readonly FineTunerService $fineTuner,
        private readonly TelnyxService $telnyx,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        return response()->json($this->payload());
    }

    public function update(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'receptionist_name' => ['nullable', 'string', 'max:255'],
            'ai_greeting' => ['nullable', 'string', 'max:2000'],
            'ai_tone' => ['nullable', 'string', 'max:255'],
            'ai_language' => ['nullable', 'string', 'max:16'],
            'ai_voice' => ['nullable', 'string', 'max:255'],
            'transfer_number' => ['nullable', 'string', 'max:50'],
            'after_hours_behavior' => ['nullable', 'string', 'max:64'],
            'recording_enabled' => ['sometimes', 'boolean'],
            'sync_now' => ['sometimes', 'boolean'],
        ]);

        $syncNow = $request->boolean('sync_now');
        unset($data['sync_now']);

        if ($request->has('recording_enabled')) {
            $data['recording_enabled'] = $request->boolean('recording_enabled');
        }

        if ($data !== []) {
            $this->firm->update($data);
        }

        $message = 'AI receptionist settings saved.';
        $syncWarning = null;

        if ($syncNow && filled($this->fineTuner->settings()['model_id'] ?? null)) {
            if ($this->fineTuner->connection() !== null) {
                $sync = $this->fineTuner->syncAgent();
                if ($sync['ok'] ?? false) {
                    $message .= ' Synthflow agent synced.';
                } else {
                    $syncWarning = $sync['error'] ?? 'unknown error';
                    $message .= ' Synthflow live sync warning: '.$syncWarning;
                }
            } else {
                $message .= ' Saved locally. Connect Synthflow on the website to sync live.';
            }
        }

        return response()->json([
            'message' => $message,
            'sync_warning' => $syncWarning,
            ...$this->payload(),
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        if ($this->fineTuner->connection() === null) {
            return response()->json([
                'message' => 'Synthflow is not connected. Connect the workspace on the website first.',
                ...$this->payload(),
            ], 422);
        }

        $result = $this->fineTuner->syncAgent();
        if (! ($result['ok'] ?? false)) {
            return response()->json([
                'message' => $result['error'] ?? 'Could not sync Synthflow agent.',
                ...$this->payload(),
            ], 422);
        }

        $message = 'First message, services, lawyers, prompt, and booking tools synced to Synthflow.';
        if (! empty($result['error'])) {
            $message .= ' Warning: '.$result['error'];
        }

        return response()->json([
            'message' => $message,
            ...$this->payload(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $firm = $this->firm->current();
        $settings = $this->fineTuner->settings();
        $connection = $this->fineTuner->connection() ?? [];
        $today = now()->toDateString();
        $connected = $this->fineTuner->configured();
        $agentId = $settings['model_id'] ?? null;
        $phone = $settings['phone_number'] ?? $firm->twilio_phone_number;
        $webhooks = $this->fineTuner->webhookUrls();

        $stats = Cache::remember("ai.stats.{$firm->id}.{$today}", 30, function () use ($today) {
            return [
                'calls_today' => Call::query()->whereDate('started_at', $today)->count(),
                'leads_today' => Lead::query()->whereDate('created_at', $today)->where('source', 'phone_ai')->count(),
                'bookings_today' => Appointment::query()->whereDate('created_at', $today)->where('source', 'phone_ai')->count(),
                'handoffs_today' => Call::query()->whereDate('started_at', $today)->where('outcome', 'transferred')->count(),
                'active_calls' => Call::query()->where('status', 'in_progress')->count(),
            ];
        });

        $recentCalls = Call::query()
            ->latest('started_at')
            ->limit(6)
            ->get()
            ->map(fn (Call $call) => [
                'id' => $call->id,
                'caller' => $call->caller_phone ?: 'Caller',
                'phone' => $call->caller_phone,
                'started_at' => optional($call->started_at)?->toIso8601String(),
                'outcome' => $call->outcome ?? $call->status,
                'duration_seconds' => $call->duration_seconds,
            ]);

        $catalog = Cache::remember(
            "ai.catalog.{$firm->id}",
            60,
            fn () => $this->receptionist->catalogKnowledge($firm)
        );

        return [
            'connected' => $connected,
            'firm_name' => (string) ($firm->firm_name ?: $firm->name),
            'subtitle' => 'Public-facing voice AI — Telnyx number + Synthflow agent kept in sync with your firm services and lawyers.',
            'server_mode' => 'synthflow_telnyx',
            'telnyx_configured' => $this->telnyx->configured(),
            'agent_name' => (string) ($firm->receptionist_name ?: 'AI Legal Assistant'),
            'phone_number' => $phone,
            'numbers_count' => filled($phone) ? 1 : 0,
            'agents_count' => filled($agentId) ? 1 : ($connected ? 1 : 0),
            'agent_id' => $agentId,
            'workspace_id' => $connection['workspace_id'] ?? ($settings['workspace_id'] ?? null),
            'base_url' => $connection['base_url'] ?? ($settings['base_url'] ?? null),
            'last_synced_at' => $settings['last_synced_at'] ?? null,
            'greeting_script' => $this->receptionist->greetingMessage($firm),
            'ai_tone' => (string) ($firm->ai_tone ?? 'Professional'),
            'ai_language' => (string) ($firm->ai_language ?? 'en'),
            'ai_voice' => (string) ($firm->ai_voice ?? ''),
            'transfer_number' => (string) ($firm->transfer_number ?? ''),
            'after_hours_behavior' => (string) ($firm->after_hours_behavior ?? 'offer_callback'),
            'recording_enabled' => (bool) ($firm->recording_enabled ?? false),
            'post_call_webhook' => $webhooks['post_call'] ?? null,
            'has_custom_prompt' => filled($firm->ai_system_prompt ?? null),
            'complete_prompt' => $this->receptionist->systemPrompt(true, $firm),
            'catalog_knowledge' => is_string($catalog) ? $catalog : (string) json_encode($catalog, JSON_PRETTY_PRINT),
            'stats' => $stats,
            'recent_calls' => $recentCalls,
            'note' => 'Use Update to save agent settings, or Sync to push services and lawyers to Synthflow.',
        ];
    }
}
