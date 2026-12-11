<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Enums\UserStatus;
use App\Models\Firm;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class SubscriptionRenewalService
{
    public function __construct(
        private readonly PlanCatalog $plans,
        private readonly StripePaymentService $stripe,
    ) {}

    /**
     * All catalog plans for renewal UI (including contact-sales / non-checkout).
     *
     * @return list<array{
     *   id: string,
     *   name: string,
     *   account_type: string,
     *   tagline: string,
     *   checkout_enabled: bool,
     *   contact_sales: bool,
     *   monthly: array{amount_label: string, amount_cents: int},
     *   yearly: array{amount_label: string, amount_cents: int}|null,
     *   features: list<string>,
     *   max_lawyers: int|null
     * }>
     */
    public function availablePlansFor(User $user): array
    {
        $out = [];

        foreach ($this->plans->all() as $id => $plan) {
            $monthly = $this->plans->checkoutSummary($id, 'monthly');
            $yearly = null;
            if (! empty($this->plans->stripePriceId($id, 'yearly')) || ($plan['yearly_price'] ?? 0) > 0) {
                try {
                    $yearly = $this->plans->checkoutSummary($id, 'yearly');
                } catch (InvalidArgumentException) {
                    $yearly = null;
                }
            }

            $out[] = [
                'id' => $id,
                'name' => (string) $plan['name'],
                'account_type' => (string) $plan['account_type'],
                'tagline' => (string) ($plan['tagline'] ?? ''),
                'checkout_enabled' => (bool) ($plan['checkout_enabled'] ?? false),
                'contact_sales' => (bool) ($plan['contact_sales'] ?? false),
                'monthly' => [
                    'amount_label' => $monthly['amount_label'].$monthly['interval_label'],
                    'amount_cents' => $monthly['amount_cents'],
                ],
                'yearly' => $yearly ? [
                    'amount_label' => $yearly['amount_label'].$yearly['interval_label'],
                    'amount_cents' => $yearly['amount_cents'],
                ] : null,
                'features' => $plan['features'] ?? [],
                'max_lawyers' => $plan['max_lawyers'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * Start Stripe Checkout for renewing / changing the subscription plan.
     *
     * @return array{checkout_url: string, session_id: string}
     */
    public function startCheckout(User $user, string $planId, string $interval): array
    {
        if (! $user->isFirmAdmin() && ! $user->isIndividual()) {
            throw new RuntimeException('Only firm admins or individual lawyers can renew billing.');
        }

        if (! $this->plans->exists($planId)) {
            throw new InvalidArgumentException("Unknown plan [{$planId}].");
        }

        $plan = $this->plans->get($planId);
        if (! ($plan['checkout_enabled'] ?? false)) {
            throw new InvalidArgumentException('This plan requires sales contact and cannot be renewed online.');
        }

        $interval = $this->plans->normalizeInterval($interval);
        $priceId = $this->plans->stripePriceId($planId, $interval);
        if (blank($priceId) && ! $this->stripe->isDummyMode()) {
            throw new RuntimeException('Stripe price is not configured for this plan/interval.');
        }

        $firm = $user->firm;
        $customerId = $user->stripe_customer_id ?: $firm?->stripe_customer_id;

        if (blank($customerId)) {
            $customer = $this->stripe->createCustomer([
                'email' => $user->email,
                'name' => $user->name,
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'firm_id' => $firm ? (string) $firm->id : '',
                    'account_type' => $user->account_type ?? ($firm?->account_type ?? ''),
                ],
            ]);
            $customerId = $customer->id;
            $user->stripe_customer_id = $customerId;
            $user->save();
            if ($firm) {
                $firm->stripe_customer_id = $customerId;
                $firm->save();
            }
        }

        $idempotency = 'renew_'.$user->id.'_'.$planId.'_'.$interval.'_'.Str::lower(Str::random(8));

        $session = $this->stripe->createCheckoutSession([
            'customer_id' => $customerId,
            'price_id' => $priceId ?: ('price_'.$planId.'_'.$interval),
            'user_id' => $user->id,
            'firm_id' => $firm?->id,
            'plan' => $planId,
            'interval' => $interval,
            'renewal' => true,
            'success_url' => url('/checkout/success?session_id={CHECKOUT_SESSION_ID}&renewed=1'),
            'cancel_url' => url('/billing/renew?cancelled=1'),
        ], $idempotency);

        Subscription::updateOrCreate(
            ['user_id' => $user->id],
            [
                'firm_id' => $firm?->id,
                'plan' => $planId,
                'interval' => $interval,
                'stripe_customer_id' => $customerId,
                'stripe_checkout_session_id' => $session->id,
                'status' => 'incomplete',
            ]
        );

        if ($firm instanceof Firm) {
            $firm->plan = $planId;
            $firm->billing_interval = $interval;
            $firm->save();
        }

        return [
            'checkout_url' => (string) $session->url,
            'session_id' => (string) $session->id,
            'dummy' => $this->stripe->isDummyMode(),
        ];
    }

    /**
     * Complete a renewal inside the mobile app (no website redirect).
     * Dummy / local Stripe: activates immediately.
     * Live Stripe: returns hosted checkout URL for an in-app WebView.
     *
     * @return array{renewed: bool, checkout_url: ?string, session_id: ?string}
     */
    public function startMobileCheckout(User $user, string $planId, string $interval): array
    {
        $checkout = $this->startCheckout($user, $planId, $interval);

        if ($this->stripe->isDummyMode() || str_starts_with((string) $checkout['session_id'], 'cs_mock_')) {
            $this->confirmMockSession((string) $checkout['session_id']);

            return [
                'renewed' => true,
                'checkout_url' => null,
                'session_id' => (string) $checkout['session_id'],
            ];
        }

        return [
            'renewed' => false,
            'checkout_url' => (string) $checkout['checkout_url'],
            'session_id' => (string) $checkout['session_id'],
        ];
    }

    public function confirmMockSession(string $sessionId): Subscription
    {
        $subscription = Subscription::with(['user', 'firm'])
            ->where('stripe_checkout_session_id', $sessionId)
            ->firstOrFail();

        if ($subscription->isActive()) {
            return $subscription;
        }

        $periodEnd = ($subscription->interval === 'yearly')
            ? now()->addYear()
            : now()->addMonth();

        $subscription->status = 'active';
        $subscription->stripe_subscription_id = 'sub_mock_'.substr(md5($sessionId), 0, 14);
        $subscription->current_period_end = $periodEnd;
        $subscription->save();

        $owner = $subscription->user;
        if ($owner) {
            $owner->status = UserStatus::Active;
            $owner->email_verified_at ??= now();
            $owner->pending_plan = null;
            $owner->pending_interval = null;
            $owner->save();
        }

        $firm = $subscription->firm;
        if ($firm) {
            $firm->status = 'active';
            $firm->subscription_status = 'active';
            $firm->plan = $subscription->plan ?: $firm->plan;
            $firm->billing_interval = $subscription->interval ?: $firm->billing_interval;
            $firm->stripe_customer_id = $subscription->stripe_customer_id ?: $firm->stripe_customer_id;
            $firm->stripe_subscription_id = $subscription->stripe_subscription_id ?: $firm->stripe_subscription_id;
            $firm->subscribed_at = $firm->subscribed_at ?? now();
            $firm->save();
        }

        return $subscription->fresh(['user', 'firm']);
    }
}
