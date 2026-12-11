<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Firm\FirmContext;
use App\Domain\Users\FirmUserService;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\Firm;
use App\Models\Jurisdiction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FirmLawyerApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function __construct(private readonly FirmUserService $users) {}

    public function index(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);
        $firmId = $this->firmIdOrFail($request);

        $query = User::query()
            ->withoutGlobalScopes()
            ->where('firm_id', $firmId)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['Lawyer', 'FirmAdmin']))
            ->with([
                'roles',
                'lawyer' => fn ($q) => $q->withCount('legalCases'),
            ])
            ->latest('id');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhereHas('lawyer', fn ($lawyer) => $lawyer->where('phone', 'like', $term));
            });
        }

        if ($request->filled('status')) {
            $status = strtolower($request->string('status')->toString());
            if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
                $query->where('status', $status);
            }
        }

        $members = $query->limit(200)->get()->map(fn (User $member) => $this->serialize($member))->values();

        return response()->json(['data' => $members]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);
        $firmId = $this->firmIdOrFail($request);
        $firm = Firm::query()->findOrFail($firmId);

        if (! $firm->canAddLawyer()) {
            throw ValidationException::withMessages([
                'email' => 'Your plan does not allow additional lawyer seats.',
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', Rule::in(['PK', 'GB', 'US', 'CA', 'AU'])],
            'status' => ['nullable', 'in:active,inactive,suspended'],
            'role' => ['nullable', Rule::in(['Lawyer', 'FirmAdmin', 'Firm Admin'])],
            'jurisdiction_ids' => ['nullable', 'array'],
            'jurisdiction_ids.*' => ['integer', 'exists:jurisdictions,id'],
        ]);

        $password = (string) $data['password'];

        $created = $this->users->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $password,
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
            'country' => strtoupper((string) ($data['country'] ?? 'PK')),
            'jurisdiction_ids' => $this->resolveJurisdictionIds($data['jurisdiction_ids'] ?? []),
        ]);

        if (($data['status'] ?? 'active') !== 'active') {
            $created = $this->users->setStatus($created, $data['status']);
        }

        $role = strtolower((string) ($data['role'] ?? 'lawyer'));
        if (str_contains($role, 'admin') && ! $created->isFirmAdmin()) {
            $created->syncRoles(['FirmAdmin']);
            $created = $created->fresh(['roles', 'lawyer']);
        }

        return response()->json([
            'success' => true,
            'message' => $created->name.' was added to the firm.',
            'temporary_password' => filled($data['password'] ?? null) ? null : $password,
            'data' => $this->serialize($created),
        ], 201);
    }

    public function update(Request $request, int $user): JsonResponse
    {
        $this->resolveApiFirmContext($request);
        $member = $this->findFirmMember($request, $user);

        if ($member->isFirmAdmin() && (int) $member->id !== (int) $request->user()?->id) {
            throw ValidationException::withMessages([
                'user' => 'Another firm admin account cannot be edited here.',
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', Rule::in(['PK', 'GB', 'US', 'CA', 'AU'])],
            'status' => ['nullable', 'in:active,inactive,suspended'],
            'jurisdiction_ids' => ['nullable', 'array'],
            'jurisdiction_ids.*' => ['integer', 'exists:jurisdictions,id'],
        ]);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => array_key_exists('phone', $data)
                ? (filled($data['phone']) ? trim((string) $data['phone']) : null)
                : ($member->lawyer?->phone),
            'country' => isset($data['country'])
                ? strtoupper((string) $data['country'])
                : ($member->lawyer?->country ?? 'PK'),
            'status' => $data['status'] ?? null,
        ];

        if (filled($data['password'] ?? null)) {
            $payload['password'] = $data['password'];
        }

        if (array_key_exists('jurisdiction_ids', $data) && is_array($data['jurisdiction_ids'])) {
            $payload['jurisdiction_ids'] = $this->resolveJurisdictionIds($data['jurisdiction_ids']);
        }

        if (! $member->isFirmAdmin()) {
            $payload['role'] = 'Lawyer';
        }

        $updated = $this->users->update($member, $payload);

        return response()->json([
            'success' => true,
            'message' => 'Lawyer details updated.',
            'data' => $this->serialize($updated),
        ]);
    }

    public function updateStatus(Request $request, int $user): JsonResponse
    {
        $this->resolveApiFirmContext($request);
        $member = $this->findFirmMember($request, $user);

        if ((int) $member->id === (int) $request->user()?->id) {
            throw ValidationException::withMessages([
                'status' => 'You cannot deactivate your own firm admin account.',
            ]);
        }

        if ($member->isFirmAdmin()) {
            throw ValidationException::withMessages([
                'status' => 'Firm admin accounts cannot be deactivated from this screen.',
            ]);
        }

        $data = $request->validate([
            'status' => ['required', 'in:active,inactive,suspended'],
        ]);

        $updated = $this->users->setStatus($member, $data['status']);

        return response()->json([
            'success' => true,
            'message' => $data['status'] === 'active'
                ? $updated->name.' was reactivated.'
                : $updated->name.' was deactivated.',
            'data' => $this->serialize($updated),
        ]);
    }

    private function firmIdOrFail(Request $request): int
    {
        $firmId = app(FirmContext::class)->id() ?? $request->user()?->firm_id;
        if (! $firmId) {
            abort(response()->json(['message' => 'No firm context.'], 403));
        }

        return (int) $firmId;
    }

    private function findFirmMember(Request $request, int $userId): User
    {
        $firmId = $this->firmIdOrFail($request);
        $member = User::query()->withoutGlobalScopes()->findOrFail($userId);

        if ((int) $member->firm_id !== $firmId) {
            abort(404);
        }

        if (! $member->hasAnyRole(['Lawyer', 'FirmAdmin'])) {
            abort(404);
        }

        return $member;
    }

    /**
     * @param  list<int|string>|null  $ids
     * @return list<int>
     */
    private function resolveJurisdictionIds(?array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids ?? [])));
        if ($ids !== []) {
            return Jurisdiction::query()
                ->active()
                ->whereIn('id', $ids)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $fallback = Jurisdiction::query()->active()->orderBy('id')->value('id');

        return $fallback ? [(int) $fallback] : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(User $member): array
    {
        $member->loadMissing(['roles', 'lawyer' => fn ($q) => $q->withCount('legalCases')]);

        $status = $member->status;
        $statusValue = is_object($status) && property_exists($status, 'value')
            ? (string) $status->value
            : (string) $status;

        return [
            'id' => (int) $member->id,
            'name' => (string) $member->name,
            'email' => (string) $member->email,
            'role' => $member->isFirmAdmin() ? 'Firm Admin' : 'Lawyer',
            'status' => $statusValue !== '' ? $statusValue : 'active',
            'cases_count' => (int) ($member->lawyer?->legal_cases_count ?? 0),
            'phone' => $member->lawyer?->phone,
            'country' => $member->lawyer?->country,
            'date_added' => optional($member->created_at)->format('M j, Y'),
        ];
    }
}
