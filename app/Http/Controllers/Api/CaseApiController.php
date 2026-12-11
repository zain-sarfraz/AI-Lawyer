<?php

namespace App\Http\Controllers\Api;

use App\Domain\Firm\FirmContext;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Lawyer;
use App\Models\LegalCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaseApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function index(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $query = LegalCase::query()
            ->with(['client', 'lawyer.user'])
            ->latest('id');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('title', 'like', $term)
                    ->orWhere('case_number', 'like', $term)
                    ->orWhere('status', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $cases = $query->limit(100)->get()->map(fn (LegalCase $case) => $this->serialize($case))->values();

        return response()->json(['data' => $cases]);
    }

    public function show(Request $request, int $legalCase): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $case = LegalCase::query()
            ->with(['client', 'lawyer.user'])
            ->findOrFail($legalCase);

        return response()->json([
            'success' => true,
            'data' => $this->serialize($case),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'status' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'practice_area' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $context = app(FirmContext::class);
        $lawyerId = $context->restrictedLawyerId()
            ?? Lawyer::withoutGlobalScopes()
                ->where('user_id', $user?->id)
                ->value('id')
            ?? Lawyer::query()->orderBy('id')->value('id');

        $clientId = $data['client_id'] ?? null;
        if (! $clientId && filled($data['client_name'] ?? null)) {
            $existing = Client::query()
                ->where('name', $data['client_name'])
                ->first();
            if ($existing) {
                $clientId = $existing->id;
            } else {
                $client = Client::query()->create([
                    'name' => $data['client_name'],
                    'status' => 'active',
                ]);
                $clientId = $client->id;
            }
        }

        $description = $data['description'] ?? null;
        if (filled($data['practice_area'] ?? null)) {
            $areaLine = 'Practice area: '.$data['practice_area'];
            $description = filled($description)
                ? $areaLine."\n\n".$description
                : $areaLine;
        }

        $case = LegalCase::query()->create([
            'firm_id' => $context->id() ?? $user?->firm_id,
            'client_id' => $clientId,
            'lawyer_id' => $lawyerId,
            'title' => $data['title'],
            'status' => $data['status'] ?? 'open',
            'description' => $description,
            'opened_on' => now()->toDateString(),
        ]);

        $case->loadMissing(['client', 'lawyer.user']);

        return response()->json([
            'success' => true,
            'data' => $this->serialize($case),
        ], 201);
    }

    public function updateStatus(Request $request, int $legalCase): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        $case = LegalCase::query()->findOrFail($legalCase);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:open,closed,in_progress,pending'],
        ]);

        $case->update(['status' => $data['status']]);
        $case->loadMissing(['client', 'lawyer.user']);

        return response()->json([
            'success' => true,
            'message' => $data['status'] === 'closed'
                ? 'Case marked closed.'
                : 'Case marked open.',
            'data' => $this->serialize($case),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(LegalCase $case): array
    {
        $description = (string) ($case->description ?? '');
        $practiceArea = $this->extractPracticeArea($description);
        $notes = $this->notesWithoutPracticeArea($description, $practiceArea);
        $opened = $case->opened_on ?? $case->created_at;

        return [
            'id' => (int) $case->id,
            'title' => (string) $case->title,
            'case_number' => (string) ($case->case_number ?? ''),
            'client_name' => $case->client?->name ?? '—',
            'client_phone' => $case->client?->phone,
            'client_email' => $case->client?->email,
            'lawyer_name' => $case->lawyer?->user?->name
                ?? $case->lawyer?->title
                ?? null,
            'status' => (string) $case->status,
            'practice_area' => $practiceArea,
            'description' => $notes !== '' ? $notes : null,
            'opened_on' => $opened?->format('M j, Y'),
            'opened_on_iso' => $opened?->toDateString(),
            'next_hearing' => $this->resolveNextHearing($case),
            'created_at' => optional($case->created_at)->format('M j, Y'),
        ];
    }

    private function resolveNextHearing(LegalCase $case): ?string
    {
        if (! $case->client_id && ! $case->lawyer_id) {
            return null;
        }

        $query = Appointment::query()
            ->where('start_at', '>=', now())
            ->whereIn('status', AppointmentStatus::blockingValues())
            ->orderBy('start_at');

        if ($case->client_id) {
            $query->where('client_id', $case->client_id);
        } elseif ($case->lawyer_id) {
            $query->where('lawyer_id', $case->lawyer_id);
        }

        $appointment = $query->first();
        if (! $appointment?->start_at) {
            return null;
        }

        return $appointment->start_at->timezone(config('app.timezone'))->format('M j, Y · g:i A');
    }

    private function extractPracticeArea(string $description): ?string
    {
        if ($description === '') {
            return null;
        }

        if (preg_match('/^Practice area:\s*(.+)$/mi', $description, $matches) === 1) {
            $area = trim((string) $matches[1]);

            return $area !== '' ? $area : null;
        }

        return null;
    }

    private function notesWithoutPracticeArea(string $description, ?string $practiceArea): string
    {
        if ($description === '') {
            return '';
        }

        $lines = preg_split("/\r\n|\n|\r/", $description) ?: [];
        $filtered = array_values(array_filter($lines, function (string $line) {
            return ! preg_match('/^\s*Practice area:\s*/i', $line);
        }));

        return trim(implode("\n", $filtered));
    }
}
