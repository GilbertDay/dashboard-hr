<x-app-layout :title="$pos['title']" active="posisi">

    @php
        $cvW = $pos['weights']['CV / Screening'];
        $psychoW = $pos['weights']['Psikotes'];
        $techW = $pos['weights']['Tes Teknis'];
        $cvThresh = $pos['thresholds']['cv'] ?? 'null';
        $psychoThresh = $pos['thresholds']['psychotest'] ?? 'null';
        $techThresh = $pos['thresholds']['technical'] ?? 'null';
        $initSkills = count($pos['skills']) ? $pos['skills'] : [''];
        $initReqs = count($pos['requirements']) ? $pos['requirements'] : [''];
    @endphp

    <div x-data="{
        modal: null,

        {{-- bobot --}}
        cvW: {{ $cvW }},
        psychoW: {{ $psychoW }},
        techW: {{ $techW }},
        cvThresh: {{ $cvThresh }},
        psychoThresh: {{ $psychoThresh }},
        techThresh: {{ $techThresh }},
        get total() {
            return (parseFloat(this.cvW) || 0) + (parseFloat(this.psychoW) || 0) + (parseFloat(this.techW) || 0);
        },
        get totalBg() {
            const t = this.total;
            if (t === 0) return 'bg-canvas text-ink-soft ring-line';
            if (Math.abs(t - 100) < 0.01) return 'bg-success-50 text-success-700 ring-success-500/20';
            return 'bg-danger-50 text-danger-700 ring-danger-500/20';
        },

        {{-- posisi --}}
        isActive: {{ $pos['status'] === 'Dibuka' ? 'true' : 'false' }},
        skills: @js($initSkills),
        requirements: @js($initReqs),
        addSkill() { this.skills.push(''); },
        removeSkill(i) { if (this.skills.length > 1) this.skills.splice(i, 1); },
        addReq() { this.requirements.push(''); },
        removeReq(i) { if (this.requirements.length > 1) this.requirements.splice(i, 1); },

        openModal(name) {
            this.modal = name;
            document.body.style.overflow = 'hidden';
        },
        closeModal() {
            this.modal = null;
            document.body.style.overflow = '';
        },
    }" @keydown.escape.window="closeModal()">

        <div class="mb-6 flex items-center gap-2 text-sm text-ink-soft">
            <a href="{{ route('page.posisi') }}" class="inline-flex items-center gap-1.5 hover:text-ink">
                <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Posisi & Bobot
            </a>
            <span class="text-ink-soft/40">/</span>
            <span class="font-medium text-ink">{{ $pos['title'] }}</span>
        </div>

        @if (session('success'))
            <div
                class="mb-5 flex items-center gap-2 rounded-xl bg-success-50 px-4 py-3 text-sm font-medium text-success-700 ring-1 ring-inset ring-success-500/20">
                <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('weights') || $errors->has('name'))
            <div
                class="mb-5 flex items-center gap-2 rounded-xl bg-danger-50 px-4 py-3 text-sm font-medium text-danger-700 ring-1 ring-inset ring-danger-500/20">
                <x-icon name="alert" class="h-4 w-4 shrink-0" />
                {{ $errors->first('weights') ?: $errors->first('name') }}
            </div>
        @endif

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
                        <button @click="openModal('posisi')"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line px-3 text-xs font-semibold text-ink-soft hover:border-ink/30 hover:text-ink">
                            <x-icon name="edit" class="h-3.5 w-3.5" /> Edit Posisi
                        </button>
                        <button @click="openModal('bobot')"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-brand-300 bg-brand-50 px-3 text-xs font-semibold text-brand-800 hover:bg-brand-100">
                            <x-icon name="scale" class="h-3.5 w-3.5" /> Edit Bobot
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
                    <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Skills / Kompetensi
                    </p>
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
                    $lines = array_values(
                        array_filter(explode("\n", $pos['job_description']), fn($l) => trim($l) !== ''),
                    );
                @endphp
                <div class="border-b border-line px-6 py-4">
                    <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Deskripsi Jabatan
                    </p>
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
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $totalBg }}">
                        Total: {{ $total }}%
                    </span>
                </div>
                <div class="space-y-4">
                    @foreach ($pos['weights'] as $label => $value)
                        <x-weight-bar :label="$label" :value="$value" />
                    @endforeach
                </div>

                @php
                    $thresholdMap = [
                        'CV / Screening' => $pos['thresholds']['cv'],
                        'Psikotes' => $pos['thresholds']['psychotest'],
                        'Tes Teknis' => $pos['thresholds']['technical'],
                    ];
                    $hasThreshold = collect($thresholdMap)->contains(fn($v) => $v !== null);
                @endphp
                @if ($hasThreshold)
                    <div class="mt-4 border-t border-line pt-4">
                        <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Threshold
                            Minimum</p>
                        <div class="grid grid-cols-3 gap-3">
                            @foreach ($thresholdMap as $label => $val)
                                <div class="rounded-xl bg-canvas px-3 py-2.5 ring-1 ring-inset ring-line">
                                    <p class="text-[11px] text-ink-soft">{{ $label }}</p>
                                    <p class="mt-0.5 font-display text-lg font-semibold tabular-nums text-ink">
                                        @if ($val !== null)
                                            {{ $val }}
                                        @else
                                            <span class="text-base font-normal text-ink-soft/40">–</span>
                                        @endif
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($total == 0)
                    <div
                        class="mt-4 flex items-center gap-1.5 rounded-lg border border-dashed border-brand-200 bg-brand-50/60 px-3 py-2.5 text-xs text-brand-700">
                        <x-icon name="alert" class="h-3.5 w-3.5 shrink-0" />
                        Bobot belum dikonfigurasi. Klik tombol Edit Bobot untuk mengisi.
                    </div>
                @elseif (abs($total - 100) > 0.01)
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

            {{-- Footer --}}
            <div class="flex items-center gap-3 border-t border-line px-6 py-4">
                <a href="{{ route('page.posisi') }}"
                    class="inline-flex h-10 items-center rounded-xl border border-line px-4 text-sm font-medium text-ink-soft hover:text-ink">
                    Kembali
                </a>
            </div>

        </div>

        {{-- ============================================================ --}}
        {{-- Modal: Edit Posisi --}}
        {{-- ============================================================ --}}
        <template x-teleport="body">
            <div x-show="modal === 'posisi'" x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="display: none;">
                <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm" @click="closeModal()"></div>

                <div x-show="modal === 'posisi'" x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                    class="relative flex w-full max-w-4xl flex-col max-h-[90vh] rounded-2xl bg-white shadow-xl ring-1 ring-inset ring-line"
                    @click.stop>
                    <div class="flex items-center justify-between border-b border-line px-6 py-4">
                        <div>
                            <h3 class="font-display text-base font-semibold text-ink">Edit Posisi</h3>
                            <p class="mt-0.5 text-xs text-ink-soft">{{ $pos['title'] }}</p>
                        </div>
                        <button @click="closeModal()"
                            class="grid h-8 w-8 place-items-center rounded-lg text-ink-soft hover:bg-canvas hover:text-ink">
                            <x-icon name="x" class="h-4 w-4" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('page.posisi.update', $pos['key']) }}"
                        class="flex min-h-0 flex-1 flex-col">
                        @csrf
                        @method('PUT')

                        <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">

                            {{-- Nama --}}
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-ink-soft">Nama Posisi <span
                                        class="text-danger-600">*</span></label>
                                <input type="text" name="name" value="{{ old('name', $pos['title']) }}"
                                    required
                                    class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                            </div>

                            {{-- Departemen --}}
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-ink-soft">Departemen <span
                                        class="text-danger-600">*</span></label>
                                <input type="text" name="department"
                                    value="{{ old('department', $pos['department']) }}" required
                                    class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                            </div>

                            {{-- Status Aktif --}}
                            <div
                                class="flex items-center justify-between rounded-xl border border-line bg-canvas px-4 py-3">
                                <div>
                                    <p class="text-sm font-semibold text-ink">Status Posisi</p>
                                    <p class="text-xs text-ink-soft"
                                        x-text="isActive ? 'Dibuka - menerima lamaran' : 'Ditutup - tidak menerima lamaran'">
                                    </p>
                                </div>
                                <button type="button" @click="isActive = !isActive"
                                    :class="isActive ? 'bg-success-500' : 'bg-line'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-150 focus:outline-none">
                                    <span :class="isActive ? 'translate-x-5' : 'translate-x-0'"
                                        class="pointer-events-none inline-block h-5 w-5 translate-x-0 transform rounded-full bg-white shadow ring-0 transition duration-150"></span>
                                </button>
                                <input type="hidden" name="is_active" :value="isActive ? '1' : '0'" />
                            </div>

                            {{-- Skills --}}
                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <label class="text-xs font-semibold text-ink-soft">Skills / Kompetensi</label>
                                    <button type="button" @click="addSkill()"
                                        class="inline-flex items-center gap-1 text-xs font-medium text-brand-700 hover:text-brand-900">
                                        <x-icon name="plus" class="h-3.5 w-3.5" /> Tambah
                                    </button>
                                </div>
                                <div class="space-y-2">
                                    <template x-for="(skill, i) in skills" :key="i">
                                        <div class="flex items-center gap-2">
                                            <input type="text" :name="`skills[${i}]`" x-model="skills[i]"
                                                placeholder="cth: SQL, Python, Ms. Excel"
                                                class="w-full rounded-xl border border-line bg-canvas px-3 py-2 text-sm text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                            <button type="button" @click="removeSkill(i)" x-show="skills.length > 1"
                                                class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-ink-soft/60 hover:bg-danger-50 hover:text-danger-600">
                                                <x-icon name="x" class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Persyaratan --}}
                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <label class="text-xs font-semibold text-ink-soft">Persyaratan</label>
                                    <button type="button" @click="addReq()"
                                        class="inline-flex items-center gap-1 text-xs font-medium text-brand-700 hover:text-brand-900">
                                        <x-icon name="plus" class="h-3.5 w-3.5" /> Tambah
                                    </button>
                                </div>
                                <div class="space-y-2">
                                    <template x-for="(req, i) in requirements" :key="i">
                                        <div class="flex items-center gap-2">
                                            <input type="text" :name="`requirements[${i}]`"
                                                x-model="requirements[i]" placeholder="cth: Minimal S1 Informatika"
                                                class="w-full rounded-xl border border-line bg-canvas px-3 py-2 text-sm text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                            <button type="button" @click="removeReq(i)"
                                                x-show="requirements.length > 1"
                                                class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-ink-soft/60 hover:bg-danger-50 hover:text-danger-600">
                                                <x-icon name="x" class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Deskripsi --}}
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-ink-soft">Deskripsi
                                    Jabatan</label>
                                <textarea name="job_description" rows="4" placeholder="Uraikan tanggung jawab dan lingkup pekerjaan..."
                                    class="w-full resize-none rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20">{{ old('job_description', $pos['job_description']) }}</textarea>
                            </div>

                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-line px-6 py-4">
                            <button type="button" @click="closeModal()"
                                class="inline-flex h-10 items-center rounded-xl border border-line px-4 text-sm font-medium text-ink-soft hover:text-ink">
                                Batal
                            </button>
                            <button type="submit"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-ink px-5 text-sm font-semibold text-canvas hover:bg-ink/90">
                                <x-icon name="check" class="h-4 w-4" /> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- ============================================================ --}}
        {{-- Modal: Edit Bobot --}}
        {{-- ============================================================ --}}
        <template x-teleport="body">
            <div x-show="modal === 'bobot'" x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="display: none;">
                <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm" @click="closeModal()"></div>

                <div x-show="modal === 'bobot'" x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                    class="relative w-full max-w-md rounded-2xl bg-white shadow-xl ring-1 ring-inset ring-line"
                    @click.stop>
                    <div class="flex items-center justify-between border-b border-line px-6 py-4">
                        <div>
                            <h3 class="font-display text-base font-semibold text-ink">Edit Bobot Evaluasi</h3>
                            <p class="mt-0.5 text-xs text-ink-soft">{{ $pos['title'] }}</p>
                        </div>
                        <button @click="closeModal()"
                            class="grid h-8 w-8 place-items-center rounded-lg text-ink-soft hover:bg-canvas hover:text-ink">
                            <x-icon name="x" class="h-4 w-4" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('page.posisi.update-weights', $pos['key']) }}">
                        @csrf
                        @method('PUT')

                        <div class="space-y-4 px-6 py-5">

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-ink-soft">CV / Screening <span
                                        class="text-danger-600">*</span></label>
                                <div class="relative">
                                    <input type="number" name="cv_weight" x-model="cvW" min="0"
                                        max="100" step="0.5" placeholder="0"
                                        class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 pr-9 text-sm font-semibold tabular-nums text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                    <span
                                        class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-ink-soft">%</span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-ink-soft">Psikotes <span
                                        class="text-danger-600">*</span></label>
                                <div class="relative">
                                    <input type="number" name="psychotest_weight" x-model="psychoW" min="0"
                                        max="100" step="0.5" placeholder="0"
                                        class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 pr-9 text-sm font-semibold tabular-nums text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                    <span
                                        class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-ink-soft">%</span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-ink-soft">
                                    Tes Teknis
                                    <span class="ml-1 font-normal text-ink-soft/60">(isi 0 jika tidak ada)</span>
                                    <span class="text-danger-600">*</span>
                                </label>
                                <div class="relative">
                                    <input type="number" name="technical_weight" x-model="techW" min="0"
                                        max="100" step="0.5" placeholder="0"
                                        class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 pr-9 text-sm font-semibold tabular-nums text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                    <span
                                        class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-ink-soft">%</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between rounded-xl px-4 py-3 ring-1 ring-inset"
                                :class="totalBg">
                                <span class="text-sm font-medium">Total Bobot</span>
                                <span class="font-display text-lg font-bold tabular-nums"
                                    x-text="total.toFixed(1).replace(/\.0$/, '') + '%'"></span>
                            </div>

                            <p x-show="Math.abs(total - 100) > 0.01 && total > 0" class="text-xs text-danger-700">
                                Total harus tepat 100%. Selisih <span
                                    x-text="Math.abs(100 - total).toFixed(1)"></span>%.
                            </p>

                            <div class="border-t border-line pt-4">
                                <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">
                                    Threshold Minimum <span
                                        class="ml-1 font-normal normal-case text-ink-soft/60">(opsional)</span></p>
                                <div class="space-y-3">
                                    <div>
                                        <label class="mb-1.5 block text-xs text-ink-soft">CV / Screening</label>
                                        <input type="number" name="cv_min_threshold" x-model="cvThresh"
                                            min="0" max="100" step="1" placeholder="–"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm tabular-nums text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs text-ink-soft">Psikotes</label>
                                        <input type="number" name="psychotest_min_threshold" x-model="psychoThresh"
                                            min="0" max="100" step="1" placeholder="–"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm tabular-nums text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs text-ink-soft">Tes Teknis <span
                                                class="font-normal text-ink-soft/60">(kosongkan jika tidak
                                                ada)</span></label>
                                        <input type="number" name="technical_min_threshold" x-model="techThresh"
                                            min="0" max="100" step="1" placeholder="–"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm tabular-nums text-ink placeholder-ink-soft/40 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20" />
                                    </div>
                                </div>
                                <p class="mt-2 text-[11px] text-ink-soft">Kandidat di bawah threshold otomatis tidak
                                    direkomendasikan.</p>
                            </div>

                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-line px-6 py-4">
                            <button type="button" @click="closeModal()"
                                class="inline-flex h-10 items-center rounded-xl border border-line px-4 text-sm font-medium text-ink-soft hover:text-ink">
                                Batal
                            </button>
                            <button type="submit" :disabled="Math.abs(total - 100) > 0.01"
                                :class="Math.abs(total - 100) > 0.01 ? 'cursor-not-allowed opacity-40' : 'hover:bg-ink/90'"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-ink px-5 text-sm font-semibold text-canvas">
                                <x-icon name="check" class="h-4 w-4" /> Simpan Bobot
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

    </div>

</x-app-layout>
