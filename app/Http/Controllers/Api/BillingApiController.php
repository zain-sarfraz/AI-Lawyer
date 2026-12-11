<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Billing\BillingSummaryService;
use App\Domain\Billing\SubscriptionRenewalService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class BillingApiController extends Controller
{
    public function __construct(
        private readonly BillingSummaryService $billing,
        private readonly SubscriptionRenewalService $renewals,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        return response()->json($this->billing->forUser($user));
    }

    public function plans(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        return response()->json([
            'plans' => $this->renewals->availablePlansFor($user),
        ]);
    }

    public function renew(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $data = $request->validate([
            'plan' => ['required', 'string'],
            'interval' => ['required', 'in:monthly,yearly'],
            'source' => ['nullable', 'in:mobile,web'],
        ]);

        try {
            if (($data['source'] ?? 'web') === 'mobile') {
                $result = $this->renewals->startMobileCheckout(
                    $user,
                    $data['plan'],
                    $data['interval'],
                );

                return response()->json($result);
            }

            $checkout = $this->renewals->startCheckout(
                $user,
                $data['plan'],
                $data['interval'],
            );

            return response()->json($checkout);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Unable to start Stripe checkout.'], 500);
        }
    }
}
