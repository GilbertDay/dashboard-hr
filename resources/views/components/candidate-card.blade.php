@props([
    'candidate' => [],
    'featured' => false,
])

@php
    $c = $candidate;
    $catVariant = match ($c['category'] ?? '') {
        'Highly Recommended' => 'success',
        'Recommended' => 'info',
        'Not Recommended' => 'danger',
        default => 'neutral',
    };
@endphp

<article @class([
    'card group relative overflow-hidden p-5 transition-shadow hover:shadow-md',
    'ring-1 ring-brand-200' => $featured,
])>
    @if ($featured)
        <span class="absolute right-0 top-0 rounded-bl-2xl bg-brand-400 px-3 py-1 text-[11px] font-semibold text-ink">
            Kandidat Teratas
        </span>
    @endif

    <div class="flex items-start gap-4">
        {{-- Rank --}}
        <div class="flex flex-col items-center gap-1 pt-1">
            <span class="font-display text-sm font-semibold text-ink-soft">#{{ $c['rank'] }}</span>
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-brand-100 font-display text-lg font-semibold text-brand-800">
                {{ $c['initials'] }}
            </div>
        </div>

        {{-- Identity --}}
        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="truncate font-display text-lg font-semibold tracking-tight text-ink">{{ $c['name'] }}
                    </h3>
                    <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-sm text-ink-soft">
                        <span class="inline-flex items-center gap-1"><x-icon name="briefcase"
                                class="h-3.5 w-3.5" />{{ $c['position'] }}</span>
                        <span class="text-ink-soft/40">·</span>
                        <span>{{ $c['experience'] }}</span>
                    </p>
                </div>
                <x-score-ring :score="$c['cvScore']" :size="$featured ? 76 : 64" label="CV Match" />
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge :variant="$catVariant" dot>{{ $c['category'] }}</x-badge>
                @foreach (array_slice($c['tags'] ?? [], 0, $featured ? 3 : 2) as $tag)
                    <x-badge variant="neutral">{{ $tag }}</x-badge>
                @endforeach
            </div>
        </div>
    </div>

    {{-- AI reasoning --}}
    <div class="mt-4 rounded-xl bg-canvas p-4 ring-1 ring-inset ring-line">
        <p
            class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-brand-700">
            <x-icon name="sparkles" class="h-3.5 w-3.5" /> AI Reasoning
        </p>
        <p class="text-sm leading-relaxed text-ink-soft">{{ $c['reasoning'] }}</p>
    </div>

    {{-- Alternative position --}}
    @if (!empty($c['altPosition']))
        <div
            class="mt-3 flex items-center gap-2 rounded-xl border border-dashed border-brand-200 bg-brand-50/50 px-4 py-2.5 text-sm">
            <x-icon name="target" class="h-4 w-4 shrink-0 text-brand-600" />
            <span class="text-ink-soft">Rekomendasi posisi alternatif:</span>
            <span class="font-semibold text-brand-900">{{ $c['altPosition'] }}</span>
            <span class="ml-auto font-semibold tabular-nums text-brand-700">{{ $c['altScore'] }} match</span>
        </div>
    @endif

    {{-- Actions --}}
    <div class="mt-4 flex items-center gap-2">
        @if (!in_array($c['stageStatus'] ?? 'screening', ['assessment', 'final_scoring', 'completed']))
            <form method="POST" action="{{ route('applications.loloskan', $c['id']) }}">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-ink px-3.5 py-2 text-sm font-semibold text-canvas transition-colors hover:bg-ink/90">
                    <x-icon name="check" class="h-4 w-4" /> Loloskan ke asesmen
                </button>
            </form>
        @else
            <span
                class="inline-flex items-center gap-1.5 rounded-xl bg-success-50 px-3.5 py-2 text-sm font-semibold text-success-700 ring-1 ring-inset ring-success-500/20">
                <x-icon name="check" class="h-4 w-4" /> Sudah di asesmen
            </span>
        @endif
        <a href="{{ route('page.ranking-awal') }}"
            class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface px-3.5 py-2 text-sm font-semibold text-ink transition-colors hover:bg-canvas">
            Detail <x-icon name="arrow-right" class="h-4 w-4" />
        </a>
        <button
            class="ml-auto grid h-9 w-9 place-items-center rounded-xl border border-line text-ink-soft transition-colors hover:text-ink">
            <x-icon name="dots" class="h-4 w-4" />
        </button>
    </div>
</article>
