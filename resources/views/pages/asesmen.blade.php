<x-app-layout title="Input Asesmen" active="asesmen" stage="Tahap 2 - Asesmen Lanjutan">

    @if ($viewMode === 'index')
        <div class="mb-6">
            <p class="text-sm text-ink-soft">Pilih posisi untuk menginput skor asesmen (Psikotes, Tes Teknis) bagi
                kandidat yang telah lolos tahap screening CV.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($positions as $pos)
                @php
                    $count = $groupedCounts[$pos['key']] ?? 0;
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
                            <x-icon name="users" class="h-5 w-5" />
                        </div>
                    </div>

                    <div class="mb-5 shrink-0">
                        <div
                            class="inline-flex items-center gap-1.5 rounded-full border border-success-200 bg-success-50 px-2.5 py-1 text-[11px] font-semibold text-success-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-success-500"></span>
                            {{ $count }} kandidat menunggu skor
                        </div>
                    </div>

                    <a href="{{ route('page.asesmen', ['posisi' => $pos['key']]) }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ink py-2.5 text-sm font-semibold text-canvas transition-colors hover:bg-ink/90">
                        Input Skor Asesmen <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            @endforeach
        </div>
    @else
        {{-- Detail Mode --}}
        @php
            $weightTotal = array_sum($position['weights']);
            $showPsikotes = ($position['weights']['Psikotes'] ?? 0) > 0;
            $showTeknis   = ($position['weights']['Tes Teknis'] ?? 0) > 0;
        @endphp

        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('page.asesmen') }}"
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
                    <span class="text-ink-soft/40">·</span>
                    <span class="text-xs text-ink-soft">{{ count($candidates) }} kandidat menunggu skor</span>
                </div>
                <div class="flex-1 border-t border-line"></div>
            </div>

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

            {{-- Bobot evaluasi reminder --}}
            <div
                class="mb-4 rounded-xl border {{ $weightTotal === 100 ? 'border-brand-200 bg-brand-50' : 'border-line bg-canvas' }} p-4">
                <p
                    class="mb-3 text-xs font-semibold uppercase tracking-wide {{ $weightTotal === 100 ? 'text-brand-700' : 'text-ink-soft' }}">
                    Bobot Evaluasi - {{ $position['title'] }}
                    @if ($weightTotal === 0)
                        <span class="ml-2 font-normal normal-case">(belum dikonfigurasi - atur di <a
                                href="{{ route('page.posisi') }}" class="underline hover:no-underline">Posisi &
                                Bobot</a>)</span>
                    @elseif ($weightTotal !== 100)
                        <span class="ml-2 font-normal normal-case text-danger-600">(total {{ $weightTotal }}% - belum
                            valid)</span>
                    @endif
                </p>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach ($position['weights'] as $label => $w)
                        <div class="text-center">
                            <p
                                class="font-display text-xl font-semibold {{ $weightTotal === 100 ? 'text-brand-900' : 'text-ink-soft' }}">
                                {{ $w }}%</p>
                            <p class="text-xs {{ $weightTotal === 100 ? 'text-brand-700' : 'text-ink-soft/70' }}">
                                {{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            @php
                $triggerableIds = collect($candidates)->filter(function($c) use ($showPsikotes, $showTeknis) {
                    return (!$showPsikotes || !is_null($c['assessment']['psikotes'])) &&
                           (!$showTeknis   || !is_null($c['assessment']['teknis']));
                })->pluck('id')->values()->all();
            @endphp

            {{-- Selection state wrapper --}}
            <div
                x-data="{
                    selected: [],
                    triggerableIds: {{ json_encode($triggerableIds) }},
                    toggle(id) {
                        if (this.selected.includes(id)) {
                            this.selected = this.selected.filter(i => i !== id);
                        } else {
                            this.selected.push(id);
                        }
                    },
                    selectAll() {
                        this.selected = [...this.triggerableIds];
                    },
                    clearAll() {
                        this.selected = [];
                    },
                    isSelected(id) {
                        return this.selected.includes(id);
                    },
                    get allSelected() {
                        return this.triggerableIds.length > 0 && this.triggerableIds.every(id => this.selected.includes(id));
                    },
                    submitTrigger() {
                        const form = document.getElementById('trigger-scoring-form');
                        form.querySelectorAll('input[name=\'application_ids[]\']').forEach(el => el.remove());
                        this.selected.forEach(id => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'application_ids[]';
                            input.value = id;
                            form.appendChild(input);
                        });
                        form.submit();
                    },
                    get canTrigger() { return this.selected.length > 0; }
                }"
            >

                {{-- Select all bar --}}
                @if (count($triggerableIds) > 0)
                <div class="mb-3 flex items-center gap-3">
                    <button
                        type="button"
                        x-on:click="allSelected ? clearAll() : selectAll()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink hover:bg-canvas"
                    >
                        <input type="checkbox" class="pointer-events-none h-3.5 w-3.5 rounded" x-bind:checked="allSelected" readonly>
                        <span x-text="allSelected ? 'Batalkan Semua' : 'Pilih Semua'"></span>
                    </button>
                    <span class="text-xs text-ink-soft" x-show="selected.length > 0" x-text="selected.length + ' dari {{ count($triggerableIds) }} kandidat dipilih'"></span>
                </div>
                @endif

                {{-- Kandidat cards --}}
                <div class="space-y-3">
                    @foreach ($candidates as $c)
                        @php
                            $catV = match ($c['category']) {
                                'Highly Recommended' => 'success',
                                'Recommended' => 'info',
                                default => 'danger',
                            };
                            $hasScores = !is_null($c['assessment']['psikotes']) || !is_null($c['assessment']['disc']);
                            $isTriggerable = (
                                (!$showPsikotes || !is_null($c['assessment']['psikotes'])) &&
                                (!$showTeknis   || !is_null($c['assessment']['teknis']))
                            );
                        @endphp

                        <div class="card overflow-hidden" id="kandidat-{{ $c['id'] }}">
                            <div class="flex items-center gap-4 border-b border-line px-5 py-4">
                                {{-- Checkbox untuk trigger --}}
                                <label
                                    class="flex shrink-0 cursor-pointer items-center"
                                    x-bind:class="'{{ $isTriggerable ? '' : 'opacity-30 cursor-not-allowed' }}'"
                                    title="{{ $isTriggerable ? 'Pilih untuk AI Scoring' : 'Lengkapi skor terlebih dahulu' }}"
                                >
                                    <input
                                        type="checkbox"
                                        {{ $isTriggerable ? '' : 'disabled' }}
                                        x-bind:checked="isSelected('{{ $c['id'] }}')"
                                        x-on:change="toggle('{{ $c['id'] }}')"
                                        class="h-4 w-4 rounded border-line text-brand-500 focus:ring-brand-300"
                                    >
                                </label>

                                <div
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-100 font-display text-base font-semibold text-brand-800">
                                    {{ $c['initials'] }}</div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-display font-semibold text-ink">{{ $c['name'] }}</p>
                                    <p class="text-xs text-ink-soft">{{ $c['education'] }} · {{ $c['experience'] }} · CV
                                        Match: <span class="font-semibold text-ink">{{ $c['cvScore'] }}</span></p>
                                </div>
                                <x-badge :variant="$catV" dot>{{ $c['category'] }}</x-badge>
                                @if ($hasScores)
                                    <x-badge variant="success"><x-icon name="check" class="h-3 w-3" /> Skor
                                        tersimpan</x-badge>
                                @else
                                    <x-badge variant="neutral">Menunggu input</x-badge>
                                @endif
                            </div>

                            <div class="border-t border-line bg-surface p-5">
                                @php
                                    $colCount  = ($showPsikotes ? 2 : 0) + ($showTeknis ? 1 : 0);
                                    $gridClass = match ($colCount) {
                                        3 => 'md:grid-cols-3',
                                        2 => 'md:grid-cols-2',
                                        default => 'md:grid-cols-1',
                                    };
                                    $initPsikotes = $c['assessment']['psikotes'] ?? '';
                                    $initTeknis   = $c['assessment']['teknis'] ?? '';
                                @endphp
                                <form method="POST" action="{{ route('page.asesmen.store', $c['id']) }}"
                                    x-data="{
                                        loading: false,
                                        psikotes: '{{ $initPsikotes }}',
                                        teknis: '{{ $initTeknis }}',
                                        get canSubmit() {
                                            @if ($showPsikotes && $showTeknis)
                                                return this.psikotes !== '' && this.teknis !== '';
                                            @elseif ($showPsikotes)
                                                return this.psikotes !== '';
                                            @elseif ($showTeknis)
                                                return this.teknis !== '';
                                            @else
                                                return true;
                                            @endif
                                        }
                                    }"
                                    @submit="loading = true">
                                    @csrf

                                    @if ($colCount > 0)
                                    <div class="mb-4 grid gap-5 {{ $gridClass }}">
                                        @if ($showPsikotes)
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-ink">Skor Psikotes <span class="text-danger-500">*</span> <span class="text-ink-soft/60">(0–100)</span></label>
                                            <input type="number" step="0.01" min="0" max="100"
                                                name="psychotest_score" required
                                                x-model="psikotes"
                                                value="{{ $initPsikotes }}"
                                                class="h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                                placeholder="Belum diisi">
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-ink">Tipe DISC</label>
                                            <select name="disc_type"
                                                class="h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                                                <option value="">— Belum diisi —</option>
                                                <optgroup label="Single Dominant">
                                                    @foreach (['D','I','S','C'] as $opt)
                                                        <option value="{{ $opt }}" @selected($c['assessment']['disc'] === $opt)>{{ $opt }}</option>
                                                    @endforeach
                                                </optgroup>
                                                <optgroup label="Dual Dominant">
                                                    @foreach (['DI','DC','DS','ID','IS','IC','SD','SI','SC','CD','CI','CS'] as $opt)
                                                        <option value="{{ $opt }}" @selected($c['assessment']['disc'] === $opt)>{{ $opt }}</option>
                                                    @endforeach
                                                </optgroup>
                                            </select>
                                        </div>
                                        @endif
                                        @if ($showTeknis)
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-ink">Skor Tes Teknis <span class="text-danger-500">*</span> <span class="text-ink-soft/60">(0–100)</span></label>
                                            <input type="number" step="0.01" min="0" max="100"
                                                name="technical_score" required
                                                x-model="teknis"
                                                value="{{ $initTeknis }}"
                                                class="h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                                placeholder="Belum diisi">
                                        </div>
                                        @endif
                                    </div>
                                    @endif

                                    <div class="mb-4">
                                        <label class="mb-1.5 block text-sm font-medium text-ink">Catatan HR <span
                                                class="text-ink-soft/60">(opsional)</span></label>
                                        <textarea name="hr_notes" rows="2"
                                            class="w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="Deskripsi hasil DISC, observasi lain, dll.">{{ $c['assessment']['notes'] ?? '' }}</textarea>
                                    </div>

                                    <div class="flex items-center justify-between">
                                        <p class="text-xs text-ink-soft">
                                            @if ($c['assessment']['updatedAt'])
                                                Terakhir diperbarui: <span class="font-medium text-ink">{{ $c['assessment']['updatedAt']->diffForHumans() }}</span>
                                            @else
                                                Belum ada skor tersimpan
                                            @endif
                                        </p>
                                        <button type="submit" x-bind:disabled="loading || !canSubmit"
                                            class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl bg-ink px-4 text-sm font-semibold text-canvas transition-colors hover:bg-ink/90 disabled:cursor-not-allowed disabled:opacity-40">
                                            <span x-show="!loading" class="flex items-center gap-1.5"><x-icon
                                                    name="check" class="h-4 w-4" /> Simpan Skor</span>
                                            <span x-show="loading" x-cloak class="flex items-center gap-1.5"><x-icon
                                                    name="refresh" class="h-4 w-4 animate-spin" /> Menyimpan...</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Trigger AI Scoring --}}
                <div
                    class="mt-4 flex items-center justify-between rounded-xl border border-dashed p-4 transition-colors"
                    x-bind:class="canTrigger ? 'border-brand-200 bg-brand-50/60' : 'border-line bg-surface'"
                >
                    <div>
                        <p class="text-sm font-medium text-ink">
                            <span x-text="selected.length > 0 ? selected.length + ' kandidat dipilih' : 'Pilih kandidat untuk AI Scoring'"></span>
                        </p>
                        <p class="mt-0.5 text-xs text-ink-soft" x-show="!canTrigger">Centang kandidat yang skornya sudah lengkap.</p>
                    </div>
                    <button
                        type="button"
                        x-bind:disabled="!canTrigger"
                        x-on:click="submitTrigger()"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold shadow-sm transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                        x-bind:class="canTrigger ? 'bg-brand-400 text-ink hover:bg-brand-500' : 'bg-line text-ink-soft'"
                    >
                        <x-icon name="sparkles" class="h-4 w-4" /> Picu AI Scoring Final
                    </button>
                </div>
            </div>

            {{-- Hidden trigger form (not nested, injected by Alpine before submit) --}}
            <form id="trigger-scoring-form" method="POST" action="{{ route('asesmen.trigger-scoring') }}" class="hidden">
                @csrf
                <input type="hidden" name="posisi" value="{{ $position['key'] }}">
            </form>
        </section>
    @endif

</x-app-layout>
