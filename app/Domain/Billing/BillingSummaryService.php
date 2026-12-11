<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Models\Firm;
use App\Models\Subscription;
use App\Models\User;

class BillingSummaryService
{
    public function __construct(private readonly PlanCatalog $plans) {}

    /**
     * @return array{
     *   plan: string,
     *   plan_id: string|null,
     *   interval: string,
     *   status: string,
     *   amount: string,
     *   amount_label: string,
     *   max_lawyers: int|null,
     *   max_lawyers_label: string,
     *   renews_on: string,
     *   subscribed_at: string,
     *   firm_name: string|null,
     *   account_type: string,
     *   is_individual: bool,
     *   can_manage: bool,
     *   features: list<string>,
     *   conditions: list<string>,
     *   stripe_customer_id: string|null,
     *   stripe_subscription_id: string|null
     * }
     */
    public function forUser(User $user): array
    {
        $user->loadMissing(['firm.subscription', 'subscription']);
        $firm = $user->firm;
        $subscription = $this->resolveSubscription($user->subscription, $firm?->subscription);

        $planId = (string) ($subscription?->plan ?: $firm?->plan ?: '');
        $interval = (string) ($subscription?->interval ?: $firm?->billing_interval ?: 'monthly');
        $status = (string) ($subscription?->status ?: $firm?->subscription_status ?: 'unknown');

        $summary = null;
        if ($planId !== '' && $this->plans->exists($planId)) {
            $summary = $this->plans->checkoutSummary($planId, $interval !== '' ? $interval : 'monthly');
        }

        $maxLawyers = $firm?->resolvedMaxLawyers();
        if ($maxLawyers === null && array_key_exists('max_lawyers', $summary ?? [])) {
            $maxLawyers = $summary['max_lawyers'];
        }

        $isIndividual = $user->isIndividual() || ($firm?->isIndividualAccount() ?? false);
        $amount = $summary
            ? ($summary['amount_label'].$summary['interval_label'])
            : '—';

        return [
            'plan' => $summary['name'] ?? ($planId !== '' ? ucfirst($planId) : 'Custom'),
            'plan_id' => $planId !== '' ? $planId : null,
            'interval' => $interval !== '' ? $interval : '—',
            'status' => $status !== '' ? $status : 'unknown',
            'amount' => $amount,
            'amount_label' => $summary['amount_label'] ?? '—',
            'max_lawyers' => $maxLawyers,
            'max_lawyers_label' => $maxLawyers === null ? 'Unlimited' : (string) $maxLawyers,
            'renews_on' => optional($subscription?->current_period_end)->format('M j, Y')
                ?: optional($firm?->subscribed_at)->format('M j, Y')
                ?: '—',
            'subscribed_at' => optional($firm?->subscribed_at)->format('M j, Y')
                ?: optional($subscription?->created_at)->format('M j, Y')
                ?: '—',
            'firm_name' => $firm?->firm_name,
            'account_type' => $isIndividual
                ? 'individual'
                : (string) ($firm?->account_type ?: 'firm'),
            'is_individual' => $isIndividual,
            'can_manage' => $user->isFirmAdmin() || $user->isIndividual(),
            'features' => $summary['features'] ?? [],
            'conditions' => $summary['conditions'] ?? [],
            'stripe_customer_id' => $firm?->stripe_customer_id,
            'stripe_subscription_id' => $firm?->stripe_subscription_id
                ?: $subscription?->stripe_subscription_id,
        ];
    }

    private function resolveSubscription(?Subscription $userSubscription, ?Subscription $firmSubscription): ?Subscription
    {
        if ($userSubscription?->isActive()) {
            return $userSubscription;
        }

        if ($firmSubscription) {
            return $firmSubscription;
        }

        return $userSubscription;
    }
}
