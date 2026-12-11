<?php

declare(strict_types=1);

namespace App\Http\Controllers\FirmAdmin;

use App\Domain\Billing\BillingSummaryService;
use App\Domain\Billing\SubscriptionRenewalService;
use App\Http\Controllers\Controller;
use App\Models\Firm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingSummaryService $billing,
        private readonly SubscriptionRenewalService $renewals,
    ) {}

    public function show(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $summary = $this->billing->forUser($user);
        $firm = $user->firm;
        if (! $firm) {
            try {
                $firm = Firm::current();
            } catch (Throwable) {
                $firm = null;
            }
        }

        return view('firm-admin.billing', [
            'firm' => $firm,
            'summary' => [
                'name' => $summary['plan'],
                'amount_label' => $summary['amount_label'],
                'interval_label' => str_contains($summary['amount'], '/year') ? '/year' : '/month',
                'features' => $summary['features'],
                'conditions' => $summary['conditions'],
            ],
            'planName' => $summary['plan'],
            'interval' => $summary['interval'],
            'status' => $summary['status'],
            'amountLabel' => $summary['amount'],
            'maxLawyers' => $summary['max_lawyers'],
            'renewsOn' => $summary['renews_on'],
            'subscribedAt' => $summary['subscribed_at'],
            'canManage' => $summary['can_manage'],
            'isIndividual' => $summary['is_individual'],
            'stripeCustomerId' => $summary['stripe_customer_id'],
            'stripeSubscriptionId' => $summary['stripe_subscription_id'],
            'renewed' => $request->boolean('renewed'),
        ]);
    }

    public function renew(): View|RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user, 403);

        if (! $user->isFirmAdmin() && ! $user->isIndividual()) {
            return redirect()
                ->route('billing')
                ->withErrors(['billing' => 'Only firm admins can renew the workspace subscription.']);
        }

        $summary = $this->billing->forUser($user);
        $plans = $this->renewals->availablePlansFor($user);

        return view('firm-admin.billing-renew', [
            'plans' => $plans,
            'currentPlan' => strtolower((string) ($summary['plan_id'] ?? '')),
            'currentInterval' => strtolower((string) ($summary['interval'] ?? 'monthly')),
            'isIndividual' => $summary['is_individual'],
        ]);
    }

    public function renewStore(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $data = $request->validate([
            'plan' => ['required', 'string'],
            'interval' => ['required', 'in:monthly,yearly'],
        ]);

        try {
            $checkout = $this->renewals->startCheckout(
                $user,
                $data['plan'],
                $data['interval'],
            );

            return redirect()->away($checkout['checkout_url']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors(['plan' => $e->getMessage()]);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['plan' => 'Unable to start Stripe checkout: '.$e->getMessage()]);
        }
    }
}
