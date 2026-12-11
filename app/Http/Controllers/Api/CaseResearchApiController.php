<?php

namespace App\Http\Controllers\Api;

use App\Enums\CaseDisposition;
use App\Http\Controllers\Api\Concerns\ResolvesApiFirmContext;
use App\Http\Controllers\Controller;
use App\Models\CaseLawRecord;
use App\Models\Court;
use App\Models\Jurisdiction;
use App\Models\Lawyer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaseResearchApiController extends Controller
{
    use ResolvesApiFirmContext;

    public function search(Request $request): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        [$lawyer, $country, $jurisdictionIds] = $this->resolveScope($request);

        $q = trim((string) $request->query('q', ''));
        $jurisdictionId = $request->integer('jurisdiction_id') ?: null;
        $courtId = $request->integer('court_id') ?: null;
        $year = $request->integer('year') ?: null;
        $caseType = trim((string) $request->query('case_type', ''));
        $dispositionRaw = $request->query('disposition');

        if ($jurisdictionId !== null && $jurisdictionIds !== [] && ! in_array($jurisdictionId, $jurisdictionIds, true)) {
            return response()->json(['message' => 'Jurisdiction not allowed for this account.'], 403);
        }

        $query = CaseLawRecord::query()
            ->with(['jurisdiction', 'court'])
            ->realOnly()
            ->when(
                $jurisdictionIds !== [],
                fn ($builder) => $builder->whereIn('jurisdiction_id', $jurisdictionIds),
                fn ($builder) => $builder->whereRaw('1 = 0')
            );

        if ($q !== '') {
            $query->where(function ($inner) use ($q) {
                $inner->where('title', 'like', "%{$q}%")
                    ->orWhere('citation', 'like', "%{$q}%")
                    ->orWhere('neutral_citation', 'like', "%{$q}%")
                    ->orWhere('case_number', 'like', "%{$q}%")
                    ->orWhere('keywords_json', 'like', "%{$q}%");
            });
        }

        if ($jurisdictionId) {
            $query->where('jurisdiction_id', $jurisdictionId);
        }

        if ($courtId) {
            $query->where('court_id', $courtId);
        }

        if ($year) {
            $query->whereYear('decision_date', $year);
        }

        if ($caseType !== '') {
            $query->where('case_type', $caseType);
        }

        if ($request->filled('disposition') && ($disposition = CaseDisposition::tryNormalize(is_string($dispositionRaw) ? $dispositionRaw : null))) {
            $query->where('disposition', $disposition->value);
        }

        $total = (clone $query)->count();

        $records = $query
            ->orderByDesc('decision_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (CaseLawRecord $record) => [
                'id' => $record->id,
                'title' => $record->title,
                'court' => $record->court?->name ?? '—',
                'jurisdiction' => $record->jurisdiction?->name
                    ?? $record->jurisdiction?->country_code
                    ?? '—',
                'year' => (string) ($record->decision_date?->format('Y') ?? ''),
                'citation' => $record->citation ?? $record->neutral_citation,
                'case_type' => $record->case_type,
                'disposition' => $record->disposition,
            ]);

        return response()->json([
            'data' => $records,
            'meta' => [
                'lawyer_country' => $country,
                'jurisdiction_count' => count($jurisdictionIds),
                'total' => $total,
                'query' => $q,
                'filters' => [
                    'q' => $q,
                    'jurisdiction_id' => $jurisdictionId,
                    'court_id' => $courtId,
                    'year' => $year,
                    'case_type' => $caseType !== '' ? $caseType : null,
                    'disposition' => is_string($dispositionRaw) ? $dispositionRaw : null,
                ],
                'filter_options' => $this->filterOptions($jurisdictionIds),
            ],
        ]);
    }

    public function show(Request $request, CaseLawRecord $caseLaw): JsonResponse
    {
        $this->resolveApiFirmContext($request);

        [, , $jurisdictionIds] = $this->resolveScope($request);

        if ($jurisdictionIds !== [] && ! in_array((int) $caseLaw->jurisdiction_id, $jurisdictionIds, true)) {
            return response()->json(['message' => 'This case is outside your jurisdiction access.'], 403);
        }

        if (! $caseLaw->isRealForUi()) {
            return response()->json(['message' => 'Case not found.'], 404);
        }

        $caseLaw->load(['jurisdiction', 'court']);

        $counsel = array_values(array_filter(
            $caseLaw->counsel_json ?? [],
            static fn ($row) => is_array($row) && filled($row['name'] ?? null)
        ));
        $labels = $caseLaw->partyLabels();
        $bench = array_values(array_filter($caseLaw->bench_json ?? []));
        $issues = array_values(array_filter($caseLaw->legal_issues_json ?? []));
        $laws = array_values(array_filter($caseLaw->laws_applied_json ?? []));
        $keywords = array_values(array_filter($caseLaw->keywords_json ?? []));
        $cited = array_values(array_filter($caseLaw->cited_cases_json ?? []));
        $reasoning = array_values(array_filter($caseLaw->court_reasoning_json ?? []));
        $p1Evidence = array_values(array_filter($caseLaw->party_one_evidence_json ?? []));
        $p2Evidence = array_values(array_filter($caseLaw->party_two_evidence_json ?? []));
        $sourceUrl = $caseLaw->primarySourceUrl();
        $hasEnrichment = filled($caseLaw->ai_summary)
            || $issues !== []
            || $laws !== []
            || $reasoning !== []
            || $cited !== []
            || $p1Evidence !== []
            || $p2Evidence !== [];

        return response()->json([
            'data' => [
                'id' => $caseLaw->id,
                'title' => $caseLaw->title,
                'citation' => $caseLaw->neutral_citation ?: $caseLaw->citation,
                'case_number' => $caseLaw->case_number,
                'case_type' => $caseLaw->case_type,
                'disposition' => $caseLaw->disposition,
                'disposition_label' => $caseLaw->dispositionLabel(),
                'jurisdiction' => $caseLaw->jurisdiction?->name
                    ?? $caseLaw->jurisdiction?->country_code,
                'court' => $caseLaw->court?->name,
                'decision_date' => optional($caseLaw->decision_date)?->format('d M Y'),
                'filing_date' => optional($caseLaw->filing_date)?->format('d M Y'),
                'source' => $caseLaw->source ? str_replace('-', ' ', (string) $caseLaw->source) : null,
                'source_url' => $sourceUrl,
                'pdf_url' => $caseLaw->pdf_url,
                'judgment_url' => $caseLaw->judgment_url,
                'party_one_label' => $labels['party_one'] ?? 'Party One',
                'party_two_label' => $labels['party_two'] ?? 'Party Two',
                'party_one_name' => $caseLaw->party_one_name,
                'party_two_name' => $caseLaw->party_two_name,
                'author_judge' => $caseLaw->author_judge,
                'bench' => $bench,
                'counsel' => array_map(static fn (array $row) => [
                    'name' => $row['name'] ?? 'Counsel',
                    'side' => $row['side'] ?? null,
                    'role' => $row['role'] ?? 'counsel',
                    'instructed_by' => $row['instructed_by'] ?? null,
                ], $counsel),
                'winner_label' => $caseLaw->winnerEnum()->value === 'not_stated'
                    ? 'Not stated in judgment'
                    : $caseLaw->displayWinnerLabel(),
                'final_order' => $caseLaw->final_order,
                'ai_summary' => $caseLaw->ai_summary,
                'legal_issues' => $issues,
                'laws_applied' => $laws,
                'party_one_evidence' => $p1Evidence,
                'party_two_evidence' => $p2Evidence,
                'court_reasoning' => $reasoning,
                'cited_cases' => $cited,
                'keywords' => $keywords,
                'is_reported' => $caseLaw->is_reported,
                'external_id' => $caseLaw->external_id,
                'ai_status' => $caseLaw->ai_status,
                'ai_model' => $caseLaw->ai_model,
                'ai_confidence' => $caseLaw->ai_confidence,
                'ai_extracted_at' => optional($caseLaw->ai_extracted_at)?->toIso8601String(),
                'needs_review' => $caseLaw->needsReview(),
                'has_enrichment' => $hasEnrichment,
                'verification_notice' => 'Verification required. AI summaries and extracted facts must be checked by a qualified lawyer before reliance. Prefer the official report when citing.',
            ],
        ]);
    }

    /**
     * @return array{0: ?Lawyer, 1: ?string, 2: list<int>}
     */
    private function resolveScope(Request $request): array
    {
        $user = $request->user();
        $lawyer = $user
            ? Lawyer::withoutGlobalScopes()->where('user_id', $user->id)->first()
            : null;

        $country = $lawyer?->country ? strtoupper((string) $lawyer->country) : null;

        if ($lawyer) {
            $jurisdictionIds = $lawyer->jurisdictions()->pluck('jurisdictions.id')->all();
            if ($jurisdictionIds === [] && $country) {
                $jurisdictionIds = Jurisdiction::query()
                    ->active()
                    ->where('country_code', $country)
                    ->pluck('id')
                    ->all();
            }
        } else {
            $jurisdictionIds = Jurisdiction::query()->active()->pluck('id')->all();
        }

        return [$lawyer, $country, array_map('intval', $jurisdictionIds)];
    }

    /**
     * @param  list<int>  $jurisdictionIds
     * @return array<string, mixed>
     */
    private function filterOptions(array $jurisdictionIds): array
    {
        $ids = $jurisdictionIds !== [] ? $jurisdictionIds : [0];

        $jurisdictions = Jurisdiction::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name', 'country_code'])
            ->map(fn (Jurisdiction $j) => [
                'id' => $j->id,
                'name' => $j->name,
                'country_code' => $j->country_code,
            ])
            ->values()
            ->all();

        $courts = Court::query()
            ->whereIn('jurisdiction_id', $ids)
            ->orderBy('name')
            ->get(['id', 'name', 'jurisdiction_id'])
            ->map(fn (Court $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'jurisdiction_id' => $c->jurisdiction_id,
            ])
            ->values()
            ->all();

        $years = CaseLawRecord::query()
            ->realOnly()
            ->whereIn('jurisdiction_id', $ids)
            ->whereNotNull('decision_date')
            ->selectRaw('YEAR(decision_date) as y')
            ->distinct()
            ->orderByDesc('y')
            ->pluck('y')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->values()
            ->all();

        $caseTypes = ['criminal', 'civil', 'writ', 'appeal', 'family', 'tax', 'other'];

        $dispositions = array_map(
            fn (CaseDisposition $d) => [
                'value' => $d->value,
                'label' => $d->label(),
            ],
            CaseDisposition::cases()
        );

        return [
            'jurisdictions' => $jurisdictions,
            'courts' => $courts,
            'years' => $years,
            'case_types' => $caseTypes,
            'dispositions' => $dispositions,
        ];
    }
}
