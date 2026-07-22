<x-app-layout title="Rekap Skor" active="rekap">

    @php
        $monthLabels = collect($availableMonths)->mapWithKeys(function ($m) {
            [$y, $mo] = explode('-', $m);
            $names = [
                '',
                'Januari',
                'Februari',
                'Maret',
                'April',
                'Mei',
                'Juni',
                'Juli',
                'Agustus',
                'September',
                'Oktober',
                'November',
                'Desember',
            ];
            return [$m => $names[(int) $mo] . ' ' . $y];
        });
        $subtitle = $selectedMonth
            ? 'Menampilkan pelamar bulan ' .
                ($monthLabels[$selectedMonth] ?? $selectedMonth) .
                ' · ' .
                count($candidates) .
                ' kandidat'
            : 'Semua komponen dalam satu tampilan - ' . count($candidates) . ' kandidat';
    @endphp

    <x-section-header title="Rekap Skor Seluruh Kandidat" :subtitle="$subtitle">
        <x-slot:actions>
            <form method="GET" action="{{ route('page.rekap') }}" class="flex items-center gap-2">
                <select name="bulan" onchange="this.form.submit()"
                    class="rounded-xl border border-line bg-surface px-3 py-2 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus:ring-2 focus:ring-brand-300">
                    <option value="">Semua Bulan</option>
                    @foreach ($availableMonths as $m)
                        <option value="{{ $m }}" @selected($selectedMonth === $m)>{{ $monthLabels[$m] }}</option>
                    @endforeach
                </select>
            </form>
            <button
                class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface px-3 py-2 text-sm font-medium text-ink hover:bg-canvas">
                <x-icon name="download" class="h-4 w-4" /> Export
            </button>
        </x-slot:actions>
    </x-section-header>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr
                        class="border-b border-line bg-canvas text-left text-[11px] font-semibold uppercase tracking-wide text-ink-soft">
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Kandidat</th>
                        <th class="px-4 py-3">Posisi</th>
                        <th class="px-4 py-3 text-center">CV Match</th>
                        <th class="px-4 py-3 text-center">Psikotes</th>
                        <th class="px-4 py-3 text-center">Tes Teknis</th>
                        <th class="px-4 py-3 text-center">Skor Akhir</th>
                        <th class="px-4 py-3">Kategori</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($candidates as $c)
                        @php
                            $catV = match ($c['finalCategory']) {
                                'Highly Recommended' => 'success',
                                'Recommended' => 'info',
                                default => 'danger',
                            };
                        @endphp
                        <tr class="hover:bg-canvas/60">
                            <td class="px-4 py-3.5 font-display font-semibold text-ink-soft">
                                {{ $c['finalRank'] ? '#' . $c['finalRank'] : '-' }}</td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div
                                        class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-100 font-display text-xs font-semibold text-brand-800">
                                        {{ $c['initials'] }}</div>
                                    <div>
                                        <p class="font-semibold text-ink">{{ $c['name'] }}</p>
                                        <p class="text-[11px] text-ink-soft">{{ $c['education'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span
                                    class="whitespace-nowrap text-xs font-medium text-ink-soft">{{ $c['position'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span @class([
                                    'font-semibold tabular-nums',
                                    'text-success-700' => $c['cvScore'] >= 80,
                                    'text-info-700' => $c['cvScore'] >= 60 && $c['cvScore'] < 80,
                                    'text-danger-700' => $c['cvScore'] < 60,
                                ])>{{ $c['cvScore'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-semibold tabular-nums text-ink">
                                {!! $c['assessment']['psikotes'] ?? '<span class="text-ink-soft/40">-</span>' !!}
                            </td>
                            <td class="px-4 py-3.5 text-center font-semibold tabular-nums text-ink">
                                {!! $c['assessment']['teknis'] ?? '<span class="text-ink-soft/40">-</span>' !!}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span
                                    class="font-display text-base font-semibold text-ink">{{ $c['finalScore'] ?? '-' }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <x-badge :variant="$catV" dot>{{ explode(' ', $c['finalCategory'])[0] }}</x-badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</x-app-layout>
