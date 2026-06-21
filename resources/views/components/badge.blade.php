@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    $variants = [
        'success' => 'bg-success-50 text-success-700 ring-success-500/20',
        'info'    => 'bg-info-50 text-info-700 ring-info-500/25',
        'danger'  => 'bg-danger-50 text-danger-700 ring-danger-500/20',
        'neutral' => 'bg-canvas text-ink-soft ring-line-strong',
        'brand'   => 'bg-brand-50 text-brand-900 ring-brand-200',
    ];
    $dotColors = [
        'success' => 'bg-success-500',
        'info'    => 'bg-info-500',
        'danger'  => 'bg-danger-500',
        'neutral' => 'bg-ink-soft',
        'brand'   => 'bg-brand-400',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ' . ($variants[$variant] ?? $variants['neutral'])]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotColors[$variant] ?? $dotColors['neutral'] }}"></span>
    @endif
    {{ $slot }}
</span>
