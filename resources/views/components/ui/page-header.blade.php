@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'mb-5 flex flex-wrap items-end justify-between gap-3']) }}>
    <div class="min-w-0 flex-1">
        <h1 class="font-display page-h1 leading-tight text-(--ink)">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 text-sm text-(--muted)">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:justify-end [&_a]:min-h-11 [&_button]:min-h-11 max-sm:[&_a]:w-full max-sm:[&_button]:w-full">
            {{ $actions }}
        </div>
    @endisset
</div>
