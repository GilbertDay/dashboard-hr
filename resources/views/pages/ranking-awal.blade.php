<x-app-layout title="Ranking Awal" active="ranking-awal" stage="Tahap 1 - Screening CV">

    @if ($viewMode === 'index')
        <div class="mb-6">
            <p class="text-sm text-ink-soft">Pilih posisi untuk melihat hasil screening CV dan kecocokan keterampilan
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
                            <x-icon name="filter" class="h-5 w-5" />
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

                    <a href="{{ route('page.ranking-awal', ['posisi' => $pos['key']]) }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ink py-2.5 text-sm font-semibold text-canvas transition-colors hover:bg-ink/90">
                        Lihat Ranking Awal <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            @endforeach
        </div>
    @else
        {{-- Detail Mode --}}
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('page.ranking-awal') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-ink-soft hover:text-ink">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Daftar Posisi
            </a>
            <a href="{{ route('page.asesmen', ['posisi' => $position['key']]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-ink px-4 py-2 text-sm font-semibold text-canvas transition-colors hover:bg-ink/90">
                <x-icon name="edit" class="h-4 w-4" /> Input Asesmen
            </a>
        </div>

        {{-- Filter bar --}}
        <form method="GET" action="{{ route('page.ranking-awal') }}" class="mb-6 flex flex-wrap items-center gap-2">
            <input type="hidden" name="posisi" value="{{ $position['key'] }}">
            <select name="sort" onchange="this.form.submit()"
                class="h-9 rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                <option value="score_desc" @selected(request('sort', 'score_desc') === 'score_desc')>Urutkan: Skor Tertinggi</option>
                <option value="rank_asc" @selected(request('sort') === 'rank_asc')>Urutkan: Peringkat</option>
                <option value="name_asc" @selected(request('sort') === 'name_asc')>Urutkan: Nama</option>
            </select>
            <select name="kategori" onchange="this.form.submit()"
                class="h-9 rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                <option value="all" @selected(request('kategori', 'all') === 'all')>Semua Kategori</option>
                <option value="Highly Recommended" @selected(request('kategori') === 'Highly Recommended')>Highly Recommended</option>
                <option value="Recommended" @selected(request('kategori') === 'Recommended')>Recommended</option>
                <option value="Not Recommended" @selected(request('kategori') === 'Not Recommended')>Not Recommended</option>
            </select>
            <div class="ml-auto flex items-center gap-2 text-sm text-ink-soft">
                <span>{{ count($candidates) }} kandidat</span>
            </div>
        </form>

        <section class="mb-10">
            {{-- Position header --}}
            <div class="mb-4 flex items-center gap-3">
                <div class="flex-1 border-t border-line"></div>
                <div class="flex shrink-0 items-center gap-2.5 rounded-full border border-line bg-surface px-4 py-1.5">
                    <span class="font-display text-sm font-semibold text-ink">{{ $position['title'] }}</span>
                </div>
                <div class="flex-1 border-t border-line"></div>
            </div>

            <div class="space-y-3">
                @foreach ($candidates as $c)
                    <x-candidate-card :candidate="$c" />
                @endforeach
            </div>
        </section>
    @endif

</x-app-layout>
