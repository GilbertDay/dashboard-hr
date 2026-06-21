@props([
    'label' => '',
    'value' => 0,
])

<div class="flex items-center gap-3">
    <span class="w-28 shrink-0 text-sm text-ink-soft">{{ $label }}</span>
    <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-line">
        <div class="h-full rounded-full bg-brand-400" style="width: {{ $value }}%"></div>
    </div>
    <span class="w-11 shrink-0 text-right text-sm font-semibold tabular-nums text-ink">{{ $value }}%</span>
</div>
