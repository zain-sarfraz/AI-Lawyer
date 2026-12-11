@extends('layouts.app')

@section('title', 'Subscription & Billing')

@section('content')
@php
    $statusTone = match (strtolower((string) $status)) {
        'active', 'trialing' => 'success',
        'past_due', 'unpaid', 'incomplete' => 'danger',
        'canceled', 'cancelled', 'inactive' => 'soft',
        default => 'soft',
    };
    $subtitle = $isIndividual
        ? 'Your individual practice subscription.'
        : ($canManage
            ? 'Firm-level plan for this workspace. Lawyers share this subscription.'
            : 'Your firm’s shared subscription. Contact your firm admin to change the plan.');
@endphp

<x-legal.page-header title="Subscription & Billing" :subtitle="$subtitle">
    @if ($canManage)
        <x-slot:actions>
            <a href="{{ route('billing.renew') }}" class="ui-btn ui-btn-primary">
                Renew Subscription
            </a>
        </x-slot:actions>
    @endif
</x-legal.page-header>

@if ($errors->has('billing'))
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        {{ $errors->first('billing') }}
    </div>
@endif

<div class="grid min-w-0 gap-4 lg:grid-cols-2">
    <x-legal.card>
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-600 dark:text-teal-300">Current plan</p>
                <h2 class="font-display mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $planName }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $amountLabel }} · {{ ucfirst((string) $interval) }}</p>
            </div>
            <x-ui.badge :tone="$statusTone">{{ ucfirst(str_replace('_', ' ', (string) $status)) }}</x-ui.badge>
        </div>

        <dl class="grid gap-3 text-sm">
            @if ($firm && ! $isIndividual)
                <div class="flex justify-between gap-3 border-t border-slate-100 pt-3 dark:border-white/10">
                    <dt class="text-slate-500">Firm</dt>
                    <dd class="font-medium text-slate-900 dark:text-white">{{ $firm->firm_name }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Account type</dt>
                    <dd class="font-medium text-slate-900 dark:text-white">{{ ucfirst((string) ($firm->account_type ?: 'firm')) }}</dd>
                </div>
            @else
                <div class="flex justify-between gap-3 border-t border-slate-100 pt-3 dark:border-white/10">
                    <dt class="text-slate-500">Account type</dt>
                    <dd class="font-medium text-slate-900 dark:text-white">Individual</dd>
                </div>
            @endif
            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">{{ $isIndividual ? 'Seats' : 'Lawyer seats' }}</dt>
                <dd class="font-medium text-slate-900 dark:text-white">{{ $maxLawyers === null ? 'Unlimited' : $maxLawyers }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">Renews on</dt>
                <dd class="font-medium text-slate-900 dark:text-white">{{ $renewsOn }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">Billing interval</dt>
                <dd class="font-medium text-slate-900 dark:text-white">{{ ucfirst((string) $interval) }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="text-slate-500">Subscribed</dt>
                <dd class="font-medium text-slate-900 dark:text-white">{{ $subscribedAt }}</dd>
            </div>
        </dl>
    </x-legal.card>

    <x-legal.card>
        <h2 class="mb-3 font-semibold text-slate-900 dark:text-white">Plan conditions</h2>
        @if (! empty($summary['features']) || ! empty($summary['conditions']))
            @if (! empty($summary['features']))
                <ul class="mb-4 list-disc space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-300">
                    @foreach ($summary['features'] as $feature)
                        <li>{{ $feature }}</li>
                    @endforeach
                </ul>
            @endif
            @if (! empty($summary['conditions']))
                <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-500">
                    @foreach ($summary['conditions'] as $condition)
                        <li>{{ $condition }}</li>
                    @endforeach
                </ol>
            @endif
        @else
            <p class="text-sm text-slate-500">No structured plan metadata is attached to this account yet.</p>
        @endif

        @if ($canManage)
            <div class="mt-4">
                <a href="{{ route('billing.renew') }}" class="ui-btn ui-btn-primary w-full sm:w-auto">Renew Subscription</a>
                <p class="mt-2 text-xs text-slate-500">Choose a plan, then complete payment on Stripe to renew.</p>
            </div>
            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                Stripe customer: <code>{{ $stripeCustomerId ?: 'n/a' }}</code><br>
                Stripe subscription: <code>{{ $stripeSubscriptionId ?: 'n/a' }}</code>
            </div>
        @elseif (! $canManage)
            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                Plan upgrades and billing changes are managed by your firm administrator.
            </div>
        @endif
    </x-legal.card>
</div>
@endsection
