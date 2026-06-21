<x-app-layout title="Dashboard" active="dashboard">

    @php
        $totalCandidates = count($candidates);
        $highlyCount = collect($candidates)->where('category', 'Highly Recommended')->count();
        $waitingCount = collect($candidates)->where('stage', 'Menunggu asesmen')->count();
    @endphp

    {{-- Stat cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Kandidat" value="{{ $totalCandidates }}" icon="users" trend="+15 pelamar baru"
            :trendUp="true" />
        <x-stat-card label="Posisi Aktif" value="{{ count($positions) }}" icon="briefcase"
            caption="Manager Operasional · Crew Store · Cook Resto" />
        <x-stat-card label="Menunggu Asesmen" value="{{ $waitingCount }}" icon="clock"
            caption="{{ $waitingCount }} kandidat sudah lolos screening" />
        <x-stat-card label="Highly Recommended" value="{{ $highlyCount }}" icon="award"
            caption="Dari {{ $totalCandidates }} total kandidat (3 posisi)" />
    </div>

    {{-- Alur 3 Tahap --}}
    <div class="mt-8">
        <x-section-header title="Alur Rekrutmen - Semua Posisi"
            subtitle="Status pipeline keseluruhan rekrutmen aktif PT Cita Rasa Mendunia" />
        <div class="grid gap-3 sm:grid-cols-3">
            @php
                $lolosScreening = collect($candidates)
                    ->whereNotIn('stage', ['Tidak lolos'])
                    ->where('stage', '!=', 'Tidak lolos')
                    ->count();
                $lolosScreening = collect($candidates)->where('category', '!=', 'Not Recommended')->count();
                $hasAssessment = collect($candidates)
                    ->filter(fn($c) => !is_null($c['assessment']['psikotes']))
                    ->count();
                $hasFinal = collect($candidates)->filter(fn($c) => !is_null($c['finalScore']))->count();

                $stages = [
                    [
                        'num' => '1',
                        'title' => 'Screening CV',
                        'sub' => 'Ranking Awal',
                        'total' => $totalCandidates,
                        'done' => $lolosScreening,
                        'color' => 'bg-brand-400',
                        'badge' => 'bg-brand-50 ring-brand-200 text-brand-900',
                    ],
                    [
                        'num' => '2',
                        'title' => 'Asesmen',
                        'sub' => 'Psikotes · Teknis · Wawancara',
                        'total' => $lolosScreening,
                        'done' => $hasAssessment,
                        'color' => 'bg-ink',
                        'badge' => 'bg-canvas ring-line text-ink',
                    ],
                    [
                        'num' => '3',
                        'title' => 'Ranking Akhir',
                        'sub' => 'Rekomendasi Final',
                        'total' => $hasAssessment,
                        'done' => $hasFinal,
                        'color' => 'bg-success-500',
                        'badge' => 'bg-success-50 ring-success-500/25 text-success-700',
                    ],
                ];
            @endphp
            @foreach ($stages as $stage)
                <div class="card relative overflow-hidden p-5">
                    <div class="flex items-start justify-between">
                        <span
                            class="grid h-9 w-9 place-items-center rounded-xl ring-1 font-display text-sm font-semibold {{ $stage['badge'] }}">{{ $stage['num'] }}</span>
                    </div>
                    <p class="mt-4 font-display text-2xl font-semibold text-ink">
                        {{ $stage['done'] }}<span
                            class="font-sans text-sm font-normal text-ink-soft">/{{ $stage['total'] }}</span>
                    </p>
                    <p class="text-sm font-semibold text-ink">{{ $stage['title'] }}</p>
                    <p class="text-xs text-ink-soft">{{ $stage['sub'] }}</p>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-canvas ring-1 ring-inset ring-line">
                        @php $pct = $stage['total'] > 0 ? round($stage['done'] / $stage['total'] * 100) : 0; @endphp
                        <div class="{{ $stage['color'] }} h-full rounded-full" style="width: {{ $pct }}%">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-3">
        {{-- Kandidat terbaru --}}
        <div class="{{ auth()->user()?->hasPrivilege('knowledge-base') ? 'xl:col-span-2' : 'xl:col-span-3' }}">
            <x-section-header title="Kandidat Terbaru">
                <x-slot:actions>
                    <a href="{{ route('page.ranking-awal') }}"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand-800">
                        Lihat semua <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </x-slot:actions>
            </x-section-header>

            @if (!auth()->user()?->hasPrivilege('knowledge-base'))
                {{-- Tampilan Grid (HR Staff) --}}
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                    @foreach (array_slice($candidates, 0, 6) as $c)
                        @php
                            $catV = match ($c['category']) {
                                'Highly Recommended' => 'success',
                                'Recommended' => 'info',
                                default => 'danger',
                            };
                        @endphp
                        <div class="card flex flex-col items-center p-4 text-center">
                            <div
                                class="mb-3 grid h-12 w-12 shrink-0 place-items-center rounded-full bg-brand-100 font-display text-base font-semibold text-brand-800">
                                {{ $c['initials'] }}</div>
                            <p class="mb-0.5 w-full truncate text-sm font-semibold text-ink">{{ $c['name'] }}</p>
                            <p class="mb-3 w-full truncate text-[11px] text-ink-soft">{{ $c['position'] }}</p>
                            <x-score-ring :score="$c['cvScore']" :size="48" label="" />
                            <div class="mt-3">
                                <x-badge :variant="$catV">{{ explode(' ', $c['category'])[0] }}</x-badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                {{-- Tampilan List (Admin) --}}
                <div class="card divide-y divide-line overflow-hidden">
                    @foreach (array_slice($candidates, 0, 6) as $c)
                        @php
                            $catV = match ($c['category']) {
                                'Highly Recommended' => 'success',
                                'Recommended' => 'info',
                                default => 'danger',
                            };
                        @endphp
                        <div class="flex items-center gap-3 px-4 py-3">
                            <div
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-100 font-display text-sm font-semibold text-brand-800">
                                {{ $c['initials'] }}</div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">{{ $c['name'] }}</p>
                                <p class="truncate text-xs text-ink-soft">{{ $c['position'] }}</p>
                            </div>
                            <x-score-ring :score="$c['cvScore']" :size="40" label="" />
                            <x-badge :variant="$catV"
                                class="hidden sm:inline-flex">{{ explode(' ', $c['category'])[0] }}</x-badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Status Indexing KB --}}
        @if (auth()->user()?->hasPrivilege('knowledge-base'))
            <div>
                <x-section-header title="Status Knowledge Base">
                    <x-slot:actions>
                        <a href="{{ route('page.knowledge-base') }}"
                            class="text-sm font-medium text-brand-700 hover:text-brand-800">
                            Kelola <x-icon name="arrow-right" class="inline h-3.5 w-3.5" />
                        </a>
                    </x-slot:actions>
                </x-section-header>

                <div class="card divide-y divide-line overflow-hidden">
                    @foreach ($knowledgeBase as $kb)
                        @php
                            $sv = match ($kb['status']) {
                                'Terindeks' => 'success',
                                'Proses' => 'info',
                                'Gagal' => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="px-4 py-3">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-ink">{{ Str::limit($kb['title'], 38) }}</p>
                                <x-badge :variant="$sv" dot class="shrink-0">{{ $kb['status'] }}</x-badge>
                            </div>
                            <p class="mt-0.5 text-[11px] text-ink-soft">{{ $kb['position'] }} · {{ $kb['updated'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

</x-app-layout>
