<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'AI Lawyer') }} — @yield('title', 'Workspace')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark');
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-full antialiased bg-(--canvas) text-(--ink)"
    x-data="shell()"
    :class="{ 'drawer-open': mobileOpen }"
    @keydown.escape.window="mobileOpen = false"
>
@php
    $user = auth()->user();
    $allows = function (?string $permission) use ($user): bool {
        if ($permission === null) {
            return true;
        }

        if (str_contains($permission, '|')) {
            foreach (explode('|', $permission) as $name) {
                if ($user?->can($name)) {
                    return true;
                }
            }

            return false;
        }

        return (bool) $user?->can($permission);
    };
    $isFirmAdminNav = $user && $user->isFirmAdmin() && $user->firm?->isFirmAccount();
    $nav = $isFirmAdminNav
        ? [
            ['group' => 'Firm Management', 'items' => [
                ['route' => 'firm.dashboard', 'match' => 'firm.dashboard', 'label' => 'Dashboard', 'icon' => 'grid', 'permission' => null],
                ['route' => 'firm.lawyers.index', 'match' => 'firm.lawyers.*', 'label' => 'Lawyers', 'icon' => 'users', 'permission' => null],
                ['route' => 'firm.billing', 'match' => 'firm.billing', 'label' => 'Subscription & Billing', 'icon' => 'credit-card', 'permission' => null],
                ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => 'My Profile', 'icon' => 'shield', 'permission' => null],
            ]],
        ]
        : [
            ['group' => 'Workspace', 'items' => [
                ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid', 'permission' => null],
                ['route' => 'schedule.index', 'match' => 'schedule.index', 'label' => 'Calendar', 'icon' => 'calendar', 'permission' => 'schedules.manage|appointments.view'],
                ['route' => 'schedule.availability', 'match' => 'schedule.availability*', 'label' => 'Availability', 'icon' => 'clock', 'permission' => 'schedules.manage'],
                ['route' => 'appointments.index', 'match' => 'appointments.*', 'label' => 'Appointments', 'icon' => 'calendar-check', 'permission' => 'appointments.view'],
            ]],
            ['group' => ($user && ($user->isIndividual() || (! $user->isFirmAdmin() && ($user->firm?->isIndividualAccount() ?? false))) ? 'Practice' : 'Firm'), 'items' => [
                ['route' => 'clients.index', 'match' => 'clients.*', 'label' => 'Clients', 'icon' => 'users', 'permission' => 'clients.view'],
                ['route' => 'cases.index', 'match' => 'cases.*', 'label' => 'Cases Management', 'icon' => 'scales', 'permission' => 'cases.view'],
                ['route' => 'case-research.index', 'match' => 'case-research.*', 'label' => 'Cases', 'icon' => 'book-open', 'permission' => 'cases.view', 'lawyer_only' => true],
                ['route' => 'services.index', 'match' => 'services.*', 'label' => 'Services', 'icon' => 'journal', 'permission' => 'services.manage'],
                ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Reports', 'icon' => 'chart', 'permission' => 'reports.view'],
                ['route' => 'ai.show', 'match' => 'ai.*', 'label' => 'Agent Setting', 'icon' => 'mic', 'permission' => 'ai.settings.manage'],
                ['route' => 'billing', 'match' => 'billing', 'label' => 'Subscription & Billing', 'icon' => 'credit-card', 'permission' => null],
                ['route' => 'settings.edit', 'match' => 'settings.*', 'label' => 'Settings', 'icon' => 'gear', 'permission' => 'firm.settings.manage'],
            ]],
        ];
    $isRestrictedLawyer = $user && $user->hasRole('Lawyer') && ! $user->isFirmAdmin();
    $nav = collect($nav)->map(function (array $section) use ($allows, $isRestrictedLawyer) {
        $section['items'] = collect($section['items'])
            ->filter(function (array $item) use ($allows, $isRestrictedLawyer) {
                if (! empty($item['lawyer_only']) && ! $isRestrictedLawyer) {
                    return false;
                }

                return $allows($item['permission']);
            })
            ->values()
            ->all();

        return $section;
    })->filter(fn (array $section) => count($section['items']) > 0)->values()->all();
    $initials = collect(explode(' ', $user->name ?? 'U'))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    $isIndividual = (bool) ($user && ($user->isIndividual() || (! $user->isFirmAdmin() && ($user->firm?->isIndividualAccount() ?? false))));
    $roleLabel = $user?->displayRoleLabel() ?? 'Team';
@endphp

<div class="flex min-h-screen w-full overflow-x-clip">
    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-30 bg-navy-950/50 lg:hidden" @click="mobileOpen = false"></div>

    <aside
        class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-white/5 bg-navy-900 text-slate-200 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:shrink-0"
        :class="mobileOpen ? 'translate-x-0 pointer-events-auto' : '-translate-x-full max-lg:invisible max-lg:pointer-events-none lg:visible lg:translate-x-0 lg:pointer-events-auto'"
        @click.capture="if ($event.target.closest('a[href]')) mobileOpen = false"
    >
        <div class="relative flex items-center gap-3 px-4 py-5">
            <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-teal-500 to-teal-600 text-sm font-extrabold text-white shadow-[0_0_0_3px_rgba(18,138,130,0.28)]">AL</div>
            <div class="min-w-0 flex-1">
                <div class="font-display text-lg font-semibold leading-none tracking-tight text-white">AI Lawyer</div>
                <div class="mt-1 text-[10px] uppercase tracking-[0.14em] text-gold-400">{{ $isFirmAdminNav ? 'Firm admin' : ($isIndividual ? 'Individual practice' : 'Legal workspace') }}</div>
            </div>
            <button
                type="button"
                class="ml-auto grid h-8 w-8 place-items-center rounded-lg text-slate-300 hover:bg-white/5 hover:text-white lg:hidden"
                @click="mobileOpen = false"
                aria-label="Close menu"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        <div class="sidebar-scroll flex-1 overflow-y-auto overscroll-contain px-3 pb-5">
            @foreach($nav as $section)
                @unless($isFirmAdminNav)
                    <div class="mb-2 mt-4 px-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $section['group'] }}</div>
                @endunless
                <nav class="space-y-1 {{ $isFirmAdminNav && $loop->first ? 'mt-4' : ($isFirmAdminNav ? 'mt-1' : '') }}">
                    @foreach($section['items'] as $item)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <a href="{{ route($item['route']) }}"
                           data-nav-prefetch
                           title="{{ $item['label'] }}"
                           class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $active ? 'bg-teal-500/20 text-teal-300 shadow-[inset_0_0_0_1px_rgba(45,212,191,0.25)]' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-ui.icon :name="$item['icon']" class="{{ $active ? 'text-teal-300' : '' }}" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endforeach
        </div>

        <div class="mt-auto border-t border-white/5 px-3 py-4">
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" class="flex w-full items-center gap-2 rounded-xl border border-white/10 py-1.5 pl-1.5 pr-2 text-left hover:bg-white/5" @click="open = !open">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-teal-500/20 text-xs font-bold text-teal-300">{{ strtoupper($initials) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold leading-tight text-white">{{ $user->name }}</span>
                        <span class="block text-[11px] text-slate-400">{{ $roleLabel }}</span>
                    </span>
                </button>
                <div x-show="open" x-cloak class="absolute bottom-full left-0 z-50 mb-2 w-56 rounded-2xl border border-white/10 bg-navy-800 p-2 shadow-xl">
                    <a class="block rounded-xl px-3 py-2 text-sm text-slate-200 hover:bg-white/5" href="{{ route('profile.edit') }}">Profile</a>
                    @can('firm.settings.manage')
                        <a class="block rounded-xl px-3 py-2 text-sm text-slate-200 hover:bg-white/5" href="{{ route('settings.edit') }}">Settings</a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="block w-full rounded-xl px-3 py-2 text-left text-sm text-slate-200 hover:bg-white/5" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col overflow-x-clip">
        <!-- Top Sticky Header Bar with Bell Notification & Sound -->
        <header class="sticky top-0 z-40 flex h-16 w-full items-center justify-between gap-2 overflow-visible border-b border-white/5 bg-navy-900 px-3 sm:px-6">
            <!-- Left: Mobile toggle & Firm indicator -->
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    class="grid h-11 w-11 min-h-[44px] min-w-[44px] place-items-center rounded-xl border border-white/10 bg-white/5 text-slate-300 shadow-sm transition hover:bg-white/10 hover:text-white lg:hidden"
                    @click="mobileOpen = true"
                    aria-label="Open menu"
                >
                    <x-ui.icon name="menu" class="h-5 w-5" />
                </button>

                <div class="flex items-center gap-2">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-teal-400 opacity-75"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-teal-500"></span>
                    </span>
                    @php $deskLabel = $isIndividual ? $user->name : ($user->firm?->firm_name ?? 'Firm Desk'); @endphp
                    <span class="inline max-w-[9.5rem] truncate text-xs font-bold uppercase tracking-wider text-teal-400 sm:hidden" title="{{ $deskLabel }}">
                        {{ $deskLabel }}
                    </span>
                    <span class="hidden text-xs font-bold uppercase tracking-wider text-teal-400 sm:inline">
                        {{ $deskLabel }}
                    </span>
                    <span class="hidden md:inline rounded-full bg-white/5 px-2 py-0.5 text-[10px] font-semibold text-slate-400">
                        {{ $roleLabel }}
                    </span>
                </div>
            </div>

            <!-- Right: Theme toggle + Notification Bell -->
            <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                <button
                    type="button"
                    @click="toggleDark()"
                    class="grid h-9 w-9 place-items-center rounded-xl border border-white/10 bg-white/5 text-slate-300 transition hover:bg-white/10 hover:text-white"
                    title="Toggle Theme"
                >
                    <span x-show="dark" x-cloak><x-ui.icon name="sun" class="h-4 w-4 text-amber-300" /></span>
                    <span x-show="!dark"><x-ui.icon name="moon" class="h-4 w-4 text-slate-300" /></span>
                </button>

                <!-- Notification Bell Component with Blinking & Sound -->
                <x-navbar-appointment-notifications />
            </div>
        </header>

        @php
            $topToast = session('success');
            if (! $topToast && request()->boolean('renewed')) {
                $topToast = 'Subscription renewed successfully.';
            }
            $topToastError = session('error');
        @endphp
        @if ($topToast)
            <div
                x-data="{ show: true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 4500)"
                x-transition.opacity.duration.300ms
                class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex justify-center px-4"
                role="status"
            >
                <div class="pointer-events-auto w-full max-w-md rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 shadow-lg dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-100">
                    {{ $topToast }}
                </div>
            </div>
        @endif
        @if ($topToastError)
            <div
                x-data="{ show: true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 5000)"
                x-transition.opacity.duration.300ms
                class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex justify-center px-4"
                role="alert"
            >
                <div class="pointer-events-auto w-full max-w-md rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 shadow-lg dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-100">
                    {{ $topToastError }}
                </div>
            </div>
        @endif

        <main class="workspace-main app-main mx-auto w-full max-w-7xl min-w-0 flex-1 overflow-x-clip pt-4 pb-6 md:pt-5 md:pb-8 lg:pt-9">
            @if(isset($errors) && $errors->any())
                <x-ui.alert tone="danger" class="mb-4">
                    <ul class="list-disc pl-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            @if(isset($pastDueWarning))
                <div class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-amber-200">
                    <div class="flex items-center gap-3">
                        <svg class="h-5 w-5 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span class="text-sm font-medium">{{ $pastDueWarning }}</span>
                    </div>
                    @if(Route::has('billing'))
                        <a href="{{ route('billing') }}" class="rounded-lg bg-amber-500/20 px-3 py-1 text-xs font-semibold text-amber-300 hover:bg-amber-500/30">Update Billing</a>
                    @elseif(Route::has('firm.billing'))
                        <a href="{{ route('firm.billing') }}" class="rounded-lg bg-amber-500/20 px-3 py-1 text-xs font-semibold text-amber-300 hover:bg-amber-500/30">Update Billing</a>
                    @endif
                </div>
            @endif

            {{-- Onboarding Checklist section hidden per user request --}}
            {{-- @include('partials.onboarding-checklist') --}}

            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
