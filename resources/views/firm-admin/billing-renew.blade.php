@extends('layouts.app')

@section('title', 'Renew Subscription')

@section('content')
@php
    $checkoutPlans = collect($plans)->filter(fn ($p) => ! empty($p['checkout_enabled']))->values();
    $defaultPlan = old('plan', $currentPlan);
    if (! $checkoutPlans->contains(fn ($p) => $p['id'] === $defaultPlan)) {
        $defaultPlan = $checkoutPlans->first()['id'] ?? ($plans[0]['id'] ?? 'growth');
    }
    $selectedPlan = $defaultPlan;
    $selectedInterval = old('interval', $currentInterval ?: 'monthly');
@endphp

<x-legal.page-header
    title="Renew Subscription"
    subtitle="Choose the plan you want to renew. You’ll complete payment securely with Stripe."
>
    <x-slot:actions>
        <a href="{{ route('billing') }}" class="ui-btn ui-btn-ghost">Back to billing</a>
    </x-slot:actions>
</x-legal.page-header>

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
        {{ $errors->first() }}
    </div>
@endif

@if ($plans === [])
    <x-legal.card>
        <p class="text-sm text-slate-500">No plans are available right now.</p>
    </x-legal.card>
@else
    <form method="POST" action="{{ route('billing.renew.store') }}" class="space-y-5" x-data="{ plan: @js($selectedPlan), interval: @js($selectedInterval) }">
        @csrf

        <x-legal.card>
            <h2 class="mb-1 font-semibold text-slate-900 dark:text-white">1. Select a plan</h2>
            <p class="mb-4 text-sm text-slate-500">Pick which subscription you want after renewal.</p>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($plans as $plan)
                    @php
                        $enabled = ! empty($plan['checkout_enabled']);
                        $contact = ! empty($plan['contact_sales']) || ! $enabled;
                    @endphp
                    <label
                        class="relative flex flex-col rounded-2xl border p-4 transition {{ $enabled ? 'cursor-pointer' : 'cursor-not-allowed opacity-80 border-slate-200 dark:border-white/10' }}"
                        @if ($enabled)
                            :class="plan === '{{ $plan['id'] }}' ? 'border-teal-500 bg-teal-50/50 ring-2 ring-teal-500/30 dark:bg-teal-500/10' : 'border-slate-200 hover:border-slate-300 dark:border-white/10'"
                        @endif
                    >
                        @if ($enabled)
                            <input type="radio" name="plan" value="{{ $plan['id'] }}" class="sr-only" x-model="plan" @checked($selectedPlan === $plan['id']) required>
                        @endif
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="font-display text-lg font-bold text-slate-900 dark:text-white">{{ $plan['name'] }}</div>
                                <div class="mt-0.5 text-xs text-slate-500">{{ $plan['tagline'] }}</div>
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                    {{ $plan['account_type'] }}
                                </span>
                                @if ($contact)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-800 dark:bg-amber-500/20 dark:text-amber-200">
                                        Contact sales
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            <span x-show="interval === 'monthly'" x-cloak>{{ $plan['monthly']['amount_label'] }}</span>
                            <span x-show="interval === 'yearly'" x-cloak>{{ $plan['yearly']['amount_label'] ?? $plan['monthly']['amount_label'] }}</span>
                        </div>
                        <ul class="mt-3 space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                            @foreach (array_slice($plan['features'], 0, 4) as $feature)
                                <li>• {{ $feature }}</li>
                            @endforeach
                        </ul>
                    </label>
                @endforeach
            </div>
        </x-legal.card>

        <x-legal.card>
            <h2 class="mb-1 font-semibold text-slate-900 dark:text-white">2. Billing interval</h2>
            <p class="mb-4 text-sm text-slate-500">Monthly or yearly billing for the selected plan.</p>
            <div class="flex flex-wrap gap-2">
                <label class="cursor-pointer">
                    <input type="radio" name="interval" value="monthly" class="sr-only" x-model="interval" @checked($selectedInterval === 'monthly')>
                    <span
                        class="inline-flex rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="interval === 'monthly' ? 'bg-navy-900 text-white' : 'border border-slate-200 text-slate-600 dark:border-white/15 dark:text-slate-300'"
                    >Monthly</span>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="interval" value="yearly" class="sr-only" x-model="interval" @checked($selectedInterval === 'yearly')>
                    <span
                        class="inline-flex rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="interval === 'yearly' ? 'bg-navy-900 text-white' : 'border border-slate-200 text-slate-600 dark:border-white/15 dark:text-slate-300'"
                    >Yearly</span>
                </label>
            </div>
        </x-legal.card>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('billing') }}" class="ui-btn ui-btn-ghost">Cancel</a>
            <button type="submit" class="ui-btn ui-btn-primary" @disabled($checkoutPlans->isEmpty())>
                Continue to Stripe
            </button>
        </div>
    </form>
@endif
@endsection
