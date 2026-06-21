@props([
    'title' => '',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'mb-4 flex flex-wrap items-end justify-between gap-3']) }}>
    <div>
        <h2 class="font-display text-lg font-semibold tracking-tight text-ink">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-0.5 text-sm text-ink-soft">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
