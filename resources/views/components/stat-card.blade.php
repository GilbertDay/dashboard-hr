@props([
    'label' => '',
    'value' => '',
    'icon' => 'grid',
    'trend' => null,
    'trendUp' => true,
    'caption' => null,
])

<div class="card p-5">
    <div class="flex items-start justify-between">
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
            <x-icon :name="$icon" />
        </span>
        @if ($trend)
            <span @class([
                'inline-flex items-center gap-1 text-xs font-semibold',
                'text-success-700' => $trendUp,
                'text-danger-700' => ! $trendUp,
            ])>
                <x-icon name="arrow-up-right" class="{{ $trendUp ? 'h-3.5 w-3.5' : 'h-3.5 w-3.5 rotate-90' }}" />
                {{ $trend }}
            </span>
        @endif
    </div>
    <p class="mt-4 font-display text-3xl font-semibold tracking-tight text-ink">{{ $value }}</p>
    <p class="mt-0.5 text-sm text-ink-soft">{{ $label }}</p>
    @if ($caption)
        <p class="mt-2 border-t border-line pt-2 text-xs text-ink-soft/80">{{ $caption }}</p>
    @endif
</div>
