@props([
    'score' => 0,
    'size' => 72,
    'label' => 'Match',
])

@php
    $stroke = 6;
    $r = ($size - $stroke) / 2;
    $c = 2 * M_PI * $r;
    $offset = $c * (1 - min(100, max(0, $score)) / 100);
    $color =
        $score >= 80
            ? 'var(--color-success-500)'
            : ($score >= 60
                ? 'var(--color-brand-400)'
                : 'var(--color-danger-500)');
@endphp

<div {{ $attributes->merge(['class' => 'relative inline-grid place-items-center']) }}
    style="width: {{ $size }}px; height: {{ $size }}px;">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}"
        class="-rotate-90">
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none"
            stroke="var(--color-line)" stroke-width="{{ $stroke }}" />
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none"
            stroke="{{ $color }}" stroke-width="{{ $stroke }}" stroke-linecap="round"
            stroke-dasharray="{{ $c }}" stroke-dashoffset="{{ $offset }}" />
    </svg>
    <div class="absolute text-center leading-none">
        <span class="font-display font-semibold text-ink"
            style="font-size: {{ $size * 0.3 }}px;">{{ $score }}</span>
        <span
            class="block text-[7px] font-medium uppercase tracking-wide mt-1 text-ink-soft">{{ $label }}</span>
    </div>
</div>
