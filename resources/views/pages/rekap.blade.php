<x-app-layout title="Rekap & Insight" active="rekap">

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
                        <th class="px-4 py-3 text-center">Wawancara</th>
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
                            <td class="px-4 py-3.5 text-center font-semibold tabular-nums text-ink">
                                {!! $c['assessment']['wawancara'] ?? '<span class="text-ink-soft/40">-</span>' !!}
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

    {{-- AI Insight per posisi --}}
    <div class="mt-8">
        <x-section-header title="AI Insight per Posisi"
            subtitle="Ringkasan evaluasi yang diproduksi sistem untuk setiap posisi aktif" />
        <div class="grid gap-4 lg:grid-cols-3">
            @php
                $insights = [
                    'manager-operasional' =>
                        'Pool kandidat Manager Operasional didominasi profil S1 dengan rata-rata CV Match Score 73. Kandidat teratas (91) unggul jauh dari rata-rata, mengindikasikan gap kualifikasi yang cukup besar. Disarankan memperjelas kriteria penilaian kepemimpinan tim untuk meningkatkan diferensiasi skor di titik tengah.',
                    'crew-store' =>
                        'Posisi Crew Store memiliki distribusi skor yang merata (44–88). Kandidat terkuat berlatar fresh graduate dengan sertifikasi relevan - mengindikasikan bahwa pengalaman formal bukan satu-satunya prediktor. Pertimbangkan menaikkan bobot tes praktis kasir pada siklus berikutnya.',
                    'cook-resto' =>
                        'Cook Resto menghasilkan kandidat terkuat secara keseluruhan (skor 94) berkat spesialisasi Chinese cuisine yang langka. Persyaratan batas usia 30 tahun berhasil mengeliminasi satu kandidat yang tidak sesuai. Kriteria lokasi (Godean) terbukti efektif menyaring kandidat dengan komitmen penempatan.',
                ];
            @endphp
            @foreach ($positions as $pos)
                <div class="card p-5">
                    <div class="mb-3 flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-display font-semibold text-ink">{{ $pos['title'] }}</h3>
                            <p class="text-xs text-ink-soft">{{ $pos['department'] }} · {{ $pos['applicants'] }}
                                pelamar</p>
                        </div>
                        <x-badge variant="success" dot>Dibuka</x-badge>
                    </div>
                    <div class="rounded-xl bg-canvas p-4 ring-1 ring-inset ring-line">
                        <p
                            class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-brand-700">
                            <x-icon name="sparkles" class="h-3.5 w-3.5" /> Ringkasan Insight
                        </p>
                        <p class="text-sm leading-relaxed text-ink-soft">
                            {{ $insights[$pos['key']] ?? 'Belum ada insight tersedia untuk posisi ini.' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</x-app-layout>
