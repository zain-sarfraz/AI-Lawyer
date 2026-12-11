<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Concerns;

use App\Domain\Firm\FirmContext;
use App\Models\Lawyer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait ResolvesApiFirmContext
{
    /**
     * Mobile Sanctum tokens are often sent to routes outside auth:sanctum.
     * Hydrate the user + firm so FirmScope matches the website session.
     */
    protected function resolveApiFirmContext(Request $request, ?int $lawyerId = null): void
    {
        if (! Auth::check()) {
            $user = Auth::guard('sanctum')->user();
            if ($user) {
                Auth::setUser($user);
            }
        }

        $context = app(FirmContext::class);
        if ($context->id() !== null) {
            return;
        }

        $user = Auth::user();
        if ($user?->firm_id) {
            $context->set((int) $user->firm_id);

            return;
        }

        $resolvedLawyerId = $lawyerId ?? ($request->filled('lawyer_id') ? $request->integer('lawyer_id') : 0);
        if ($resolvedLawyerId <= 0) {
            return;
        }

        $firmId = Lawyer::withoutGlobalScopes()
            ->whereKey($resolvedLawyerId)
            ->value('firm_id');

        if ($firmId) {
            $context->set((int) $firmId);
        }
    }
}
