<x-app-layout :title="$pos['title']" active="posisi">

    <div class="mb-6 flex items-center gap-2 text-sm text-ink-soft">
        <a href="{{ route('page.posisi') }}" class="inline-flex items-center gap-1.5 hover:text-ink">
            <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Posisi & Bobot
        </a>
        <span class="text-ink-soft/40">/</span>
        <span class="font-medium text-ink">{{ $pos['title'] }}</span>
    </div>

    <div class="card overflow-hidden">

        {{-- Header --}}
        <div class="border-b border-line px-6 py-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-xl font-semibold text-ink">{{ $pos['title'] }}</h2>
                    <p class="mt-1 text-sm text-ink-soft">{{ $pos['department'] }}</p>
                </div>
                <div class="flex items-center gap-3">
                    @php $statusVariant = $pos['status'] === 'Dibuka' ? 'success' : 'neutral'; @endphp
                    <x-badge :variant="$statusVariant" dot>{{ $pos['status'] }}</x-badge>
                    <button
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-brand-300 bg-brand-50 px-3 text-xs font-semibold text-brand-800 hover:bg-brand-100">
                        <x-icon name="edit" class="h-3.5 w-3.5" /> Edit Bobot
                    </button>
                </div>
            </div>
            <p class="mt-3 text-sm text-ink-soft">
                <span class="font-semibold text-ink">{{ $pos['applicants'] }}</span> pelamar aktif
            </p>
        </div>

        {{-- Skills --}}
        @if (count($pos['skills']) > 0)
            <div class="border-b border-line px-6 py-4">
                <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Skills / Kompetensi</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($pos['skills'] as $skill)
                        <span
                            class="rounded-lg bg-canvas px-2.5 py-1 text-xs font-medium text-ink-soft ring-1 ring-inset ring-line">{{ $skill }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Persyaratan --}}
        <div class="border-b border-line px-6 py-4">
            <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Persyaratan</p>
            @if (count($pos['requirements']) > 0)
                <ul class="space-y-2">
                    @foreach ($pos['requirements'] as $req)
                        <li class="flex items-start gap-2 text-sm text-ink-soft">
                            <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-success-600" />
                            {{ $req }}
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm italic text-ink-soft/60">Belum ada persyaratan.</p>
            @endif
        </div>

        {{-- Deskripsi Jabatan --}}
        @if ($pos['job_description'])
            @php
                $lines = array_values(array_filter(explode("\n", $pos['job_description']), fn($l) => trim($l) !== ''));
            @endphp
            <div class="border-b border-line px-6 py-4">
                <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Deskripsi Jabatan</p>
                @if (count($lines) > 1)
                    <ul class="space-y-2">
                        @foreach ($lines as $line)
                            <li class="flex items-start gap-2 text-sm text-ink-soft">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ink-soft/40"></span>
                                {{ $line }}
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm leading-relaxed text-ink-soft">{{ $pos['job_description'] }}</p>
                @endif
            </div>
        @endif

        {{-- Bobot Evaluasi --}}
        @php
            $total = array_sum($pos['weights']);
            $totalBg =
                $total === 100
                    ? 'bg-success-50 text-success-700 ring-success-500/20'
                    : ($total === 0
                        ? 'bg-canvas text-ink-soft ring-line'
                        : 'bg-danger-50 text-danger-700 ring-danger-500/20');
        @endphp
        <div class="px-6 py-5">
            <div class="mb-4 flex items-center justify-between">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Bobot Evaluasi</p>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $totalBg }}">
                    Total: {{ $total }}%
                </span>
            </div>

            <div class="space-y-4">
                @foreach ($pos['weights'] as $label => $value)
                    <x-weight-bar :label="$label" :value="$value" />
                @endforeach
            </div>

            @if ($total === 0)
                <div
                    class="mt-4 flex items-center gap-1.5 rounded-lg border border-dashed border-brand-200 bg-brand-50/60 px-3 py-2.5 text-xs text-brand-700">
                    <x-icon name="alert" class="h-3.5 w-3.5 shrink-0" />
                    Bobot belum dikonfigurasi. Klik tombol Edit Bobot untuk mengisi.
                </div>
            @elseif ($total !== 100)
                <div
                    class="mt-4 flex items-center gap-1.5 rounded-lg bg-danger-50 px-3 py-2.5 text-xs text-danger-700 ring-1 ring-inset ring-danger-500/20">
                    <x-icon name="alert" class="h-3.5 w-3.5 shrink-0" />
                    Total bobot {{ $total }}% - harus 100%.
                </div>
            @else
                <div
                    class="mt-4 flex items-center gap-1.5 rounded-lg bg-success-50 px-3 py-2.5 text-xs text-success-700 ring-1 ring-inset ring-success-500/20">
                    <x-icon name="check-circle" class="h-3.5 w-3.5 shrink-0" />
                    Bobot valid - siap digunakan untuk Tahap 3.
                </div>
            @endif
        </div>

        {{-- Footer actions --}}
        <div class="flex items-center gap-3 border-t border-line px-6 py-4">
            <a href="{{ route('page.posisi') }}"
                class="inline-flex h-10 items-center rounded-xl border border-line px-4 text-sm font-medium text-ink-soft hover:text-ink">
                Kembali
            </a>
        </div>

    </div>

</x-app-layout>
