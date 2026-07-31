<x-app-layout title="Ranking Akhir" active="ranking-akhir" stage="Tahap 3 - Rekomendasi Final">
<div x-data="{ confirmOpen: false, confirmName: '', pendingForm: null }">

    @if ($lastScoredAt)
        <div
            class="mb-5 flex items-center justify-between rounded-xl border border-success-500/30 bg-success-50 px-5 py-3.5">
            <div class="flex items-center gap-2 text-sm text-success-700">
                <x-icon name="check-circle" class="h-5 w-5" />
                <span>AI Scoring Final selesai diproses -
                    <strong>{{ $lastScoredAt->format('d M Y, H:i') }}</strong></span>
            </div>
            <div class="flex items-center gap-2">
                <button
                    class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface px-3 py-2 text-sm font-medium text-ink hover:bg-canvas">
                    <x-icon name="download" class="h-4 w-4" /> Export PDF
                </button>
                <button
                    class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface px-3 py-2 text-sm font-medium text-ink hover:bg-canvas">
                    <x-icon name="download" class="h-4 w-4" /> Export Excel
                </button>
            </div>
        </div>
    @endif

    @if (session('success'))
        <div
            class="mb-4 flex items-center gap-2 rounded-xl border border-success-500/30 bg-success-50 px-4 py-3 text-sm text-success-700">
            <x-icon name="check-circle" class="h-5 w-5 shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('warning'))
        <div
            class="mb-4 flex items-center gap-2 rounded-xl border border-warning-500/30 bg-warning-50 px-4 py-3 text-sm text-warning-700">
            <x-icon name="alert-triangle" class="h-5 w-5 shrink-0" />
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    @if ($viewMode === 'index')
        <div class="mb-6">
            <p class="text-sm text-ink-soft">Pilih posisi untuk melihat hasil akhir dan rekomendasi
                kandidat.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($positions as $pos)
                @php
                    $stats = $groupedStats[$pos['key']] ?? ['highly' => 0, 'rec' => 0, 'not_rec' => 0, 'total' => 0];
                @endphp
                <div class="card flex flex-col p-5">
                    <div class="mb-4 flex flex-1 items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display text-lg font-semibold leading-tight text-ink">{{ $pos['title'] }}
                            </h3>
                            <p class="mt-1 text-xs text-ink-soft">{{ $pos['department'] }}</p>
                        </div>
                        <div
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-200">
                            <x-icon name="award" class="h-5 w-5" />
                        </div>
                    </div>

                    <div class="mb-5 grid shrink-0 grid-cols-3 gap-2">
                        <div
                            class="flex h-16 flex-col items-center justify-center rounded-lg bg-success-50 text-center ring-1 ring-inset ring-success-500/20">
                            <p class="font-display text-lg font-semibold leading-none text-ink">{{ $stats['highly'] }}
                            </p>
                            <p class="mt-1 text-[10px] text-success-700">Highly</p>
                        </div>
                        <div
                            class="flex h-16 flex-col items-center justify-center rounded-lg bg-info-50 text-center ring-1 ring-inset ring-info-500/25">
                            <p class="font-display text-lg font-semibold leading-none text-ink">{{ $stats['rec'] }}</p>
                            <p class="mt-1 text-[10px] text-info-700">Recommended</p>
                        </div>
                        <div
                            class="flex h-16 flex-col items-center justify-center rounded-lg bg-danger-50 text-center ring-1 ring-inset ring-danger-500/20">
                            <p class="font-display text-lg font-semibold leading-none text-ink">{{ $stats['not_rec'] }}
                            </p>
                            <p class="mt-1 text-[10px] text-danger-700">Not Rec.</p>
                        </div>
                    </div>

                    <a href="{{ route('page.ranking-akhir', ['posisi' => $pos['key']]) }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ink py-2.5 text-sm font-semibold text-canvas transition-colors hover:bg-ink/90">
                        Lihat Ranking Akhir <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            @endforeach
        </div>
    @else
        {{-- Detail Mode --}}
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('page.ranking-akhir') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-ink-soft hover:text-ink">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Daftar Posisi
            </a>
        </div>

        <section class="mb-10">
            {{-- Position header --}}
            <div class="mb-4 flex items-center gap-3">
                <div class="flex-1 border-t border-line"></div>
                <div class="flex shrink-0 items-center gap-2.5 rounded-full border border-line bg-surface px-4 py-1.5">
                    <span class="font-display text-sm font-semibold text-ink">{{ $position['title'] }}</span>
                </div>
                <div class="flex-1 border-t border-line"></div>
            </div>

            @php
                $highlyCount = collect($candidates)->where('finalCategory', 'Highly Recommended')->count();
                $recCount = collect($candidates)->where('finalCategory', 'Recommended')->count();
                $notCount = collect($candidates)->where('finalCategory', 'Not Recommended')->count();
            @endphp

            {{-- Mini summary --}}
            <div class="mb-4 grid grid-cols-3 gap-2">
                <div class="rounded-xl bg-success-50 py-3 text-center ring-1 ring-inset ring-success-500/20">
                    <p class="font-display text-2xl font-semibold text-ink">{{ $highlyCount }}</p>
                    <p class="text-xs text-success-700">Highly Recommended</p>
                </div>
                <div class="rounded-xl bg-info-50 py-3 text-center ring-1 ring-inset ring-info-500/25">
                    <p class="font-display text-2xl font-semibold text-ink">{{ $recCount }}</p>
                    <p class="text-xs text-info-700">Recommended</p>
                </div>
                <div class="rounded-xl bg-danger-50 py-3 text-center ring-1 ring-inset ring-danger-500/20">
                    <p class="font-display text-2xl font-semibold text-ink">{{ $notCount }}</p>
                    <p class="text-xs text-danger-700">Not Recommended</p>
                </div>
            </div>

            {{-- Ranking cards --}}
            <div class="space-y-3">
                @foreach ($candidates as $c)
                    @php
                        $catV = match ($c['finalCategory'] ?? '') {
                            'Highly Recommended' => 'success',
                            'Recommended' => 'info',
                            'Not Recommended' => 'danger',
                            default => 'neutral',
                        };
                        $catLabel = $c['finalCategory'] ?? 'Belum dinilai';
                    @endphp
                    <div class="card overflow-hidden">
                        {{-- Header --}}
                        <div class="flex items-start gap-4 p-5">
                            <div class="flex flex-col items-center gap-1 pt-1">
                                <span class="font-display text-sm font-semibold text-ink-soft">
                                    {{ $c['finalRank'] !== null ? '#' . $c['finalRank'] : '-' }}
                                </span>
                                <div
                                    class="grid h-12 w-12 place-items-center rounded-full bg-brand-100 font-display text-lg font-semibold text-brand-800">
                                    {{ $c['initials'] }}
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-display font-semibold text-ink">{{ $c['name'] }}</p>
                                        <p class="mt-0.5 text-xs text-ink-soft">{{ $c['education'] }} ·
                                            {{ $c['experience'] }}</p>
                                        <div class="mt-2">
                                            <x-badge :variant="$catV" dot>{{ $catLabel }}</x-badge>
                                        </div>
                                    </div>
                                    @if ($c['finalScore'])
                                        <x-score-ring :score="$c['finalScore']" label="SKOR AKHIR" :size="70" />
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Body --}}
                        <div class="grid gap-5 border-t border-line p-5 lg:grid-cols-2">
                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-soft">Komponen
                                    Skor</p>
                                <div class="space-y-2">
                                    @foreach (['CV / Screening' => $c['cvScore'], 'Psikotes' => $c['assessment']['psikotes'], 'Tes Teknis' => $c['assessment']['teknis']] as $lbl => $val)
                                        <div class="flex items-center gap-3 text-sm">
                                            <span class="w-32 shrink-0 text-ink-soft">{{ $lbl }}</span>
                                            <div
                                                class="h-2 flex-1 overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-line">
                                                <div class="h-full rounded-full bg-brand-400"
                                                    style="width: {{ $val ?? 0 }}%"></div>
                                            </div>
                                            <span
                                                class="w-8 shrink-0 text-right font-semibold tabular-nums text-ink">{{ $val ?? '-' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex flex-col gap-3">
                                <div>
                                    <p
                                        class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-brand-700">
                                        <x-icon name="sparkles" class="h-3.5 w-3.5" /> Reasoning Final
                                    </p>
                                    <p class="text-sm leading-relaxed text-ink-soft text-justify">
                                        {{ $c['finalReasoning'] ?? 'Asesmen lanjutan belum selesai. Reasoning final akan tersedia setelah semua skor diinput dan AI Scoring dipicu.' }}
                                    </p>
                                </div>
                                @if ($c['altPosition'])
                                    <div
                                        class="flex items-center gap-2 rounded-xl border border-dashed border-brand-200 bg-brand-50/60 px-3 py-2 text-xs">
                                        <x-icon name="target" class="h-3.5 w-3.5 text-brand-600" />
                                        <span class="text-ink-soft">Alternatif:</span>
                                        <span class="font-semibold text-brand-900">{{ $c['altPosition'] }}</span>
                                        <span class="ml-auto font-semibold text-brand-700">{{ $c['altScore'] }}
                                            match</span>
                                    </div>
                                @endif
                                <div class="mt-auto flex items-end justify-between gap-3">
                                    <form method="POST" action="{{ route('asesmen.invalidate', $c['id']) }}">
                                        @csrf
                                        <button type="button"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink-soft hover:bg-canvas hover:text-ink"
                                            @click="confirmName = '{{ addslashes($c['name']) }}'; pendingForm = $el.closest('form'); confirmOpen = true">
                                            <x-icon name="edit" class="h-3.5 w-3.5" /> Edit Skor
                                        </button>
                                    </form>
                                    @if ($c['evaluatedAt'])
                                        <span class="flex items-center gap-1 text-[10px] text-ink-soft/60">
                                            <x-icon name="clock" class="h-3 w-3" />
                                            {{ $c['evaluatedAt']->format('d M Y, H:i') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Confirm Reset Modal --}}
    <div x-show="confirmOpen" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center px-4"
        @keydown.escape.window="confirmOpen = false">
        <div class="absolute inset-0 bg-ink/50" @click="confirmOpen = false"></div>
        <div class="relative w-full max-w-sm rounded-2xl border border-line bg-canvas p-6 shadow-2xl"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95">
            <div class="mb-1 flex items-center gap-3">
                <div class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-warning-50 text-warning-600 ring-1 ring-warning-200">
                    <x-icon name="alert-triangle" class="h-4.5 w-4.5" />
                </div>
                <h3 class="font-display text-base font-semibold text-ink">Reset Skor Final?</h3>
            </div>
            <p class="mb-6 mt-3 text-sm leading-relaxed text-ink-soft">
                Skor final <span class="font-semibold text-ink" x-text="confirmName"></span> akan dihapus.
                Kandidat akan kembali ke antrian asesmen.
            </p>
            <div class="flex justify-end gap-2">
                <button type="button"
                    class="rounded-xl border border-line bg-surface px-4 py-2 text-sm font-medium text-ink-soft hover:bg-canvas hover:text-ink"
                    @click="confirmOpen = false">
                    Batal
                </button>
                <button type="button"
                    class="rounded-xl bg-danger-500 px-4 py-2 text-sm font-semibold text-white hover:bg-danger-700"
                    @click="pendingForm.submit(); confirmOpen = false">
                    Ya, Reset
                </button>
            </div>
        </div>
    </div>

</div>
</x-app-layout>
