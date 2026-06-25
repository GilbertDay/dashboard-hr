<x-app-layout title="Posisi & Bobot" active="posisi">

    @if (session('success'))
        <div
            class="mb-5 flex items-center gap-2 rounded-xl bg-success-50 px-4 py-3 text-sm font-medium text-success-700 ring-1 ring-inset ring-success-500/20">
            <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->has('weights'))
        <div
            class="mb-5 flex items-center gap-2 rounded-xl bg-danger-50 px-4 py-3 text-sm font-medium text-danger-700 ring-1 ring-inset ring-danger-500/20">
            <x-icon name="alert" class="h-4 w-4 shrink-0" />
            {{ $errors->first('weights') }}
        </div>
    @endif

    <div x-data="{
        open: false,
        requirements: [''],
        skills: [''],
        addSkill() { this.skills.push(''); },
        removeSkill(i) { if (this.skills.length > 1) this.skills.splice(i, 1); },
        cvW: '',
        psychoW: '',
        techW: '',
        isActive: true,
        get total() {
            return (parseFloat(this.cvW) || 0) + (parseFloat(this.psychoW) || 0) + (parseFloat(this.techW) || 0);
        },
        get totalColor() {
            const t = this.total;
            if (t === 0) return 'text-ink-soft';
            if (Math.abs(t - 100) < 0.01) return 'text-success-700';
            return 'text-danger-700';
        },
        get totalBg() {
            const t = this.total;
            if (t === 0) return 'bg-canvas text-ink-soft ring-line';
            if (Math.abs(t - 100) < 0.01) return 'bg-success-50 text-success-700 ring-success-500/20';
            return 'bg-danger-50 text-danger-700 ring-danger-500/20';
        },
        addReq() { this.requirements.push(''); },
        removeReq(i) { if (this.requirements.length > 1) this.requirements.splice(i, 1); },
        openModal() { this.open = true;
            document.body.style.overflow = 'hidden'; },
        closeModal() { this.open = false;
            document.body.style.overflow = ''; },
    }">

        <div class="mb-5 flex items-center justify-between">
            <p class="text-sm text-ink-soft">Kelola posisi yang dibuka dan konfigurasi bobot evaluasi per posisi. Total
                bobot harus berjumlah 100%.</p>
            <button @click="openModal()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-ink px-4 py-2.5 text-sm font-semibold text-canvas hover:bg-ink/90">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Posisi
            </button>
        </div>

        {{-- Filter departemen --}}
        @if (count($departments) > 1)
            <div class="mb-5 flex items-center gap-3">
                <label class="text-xs font-medium text-ink-soft">Filter departemen:</label>
                <select onchange="window.location.href=this.value"
                    class="rounded-xl border border-line bg-canvas px-3 py-2 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="{{ route('page.posisi') }}" @selected($activeDepartment === 'all')>Semua Departemen</option>
                    @foreach ($departments as $dept)
                        <option value="{{ route('page.posisi', ['department' => $dept]) }}"
                            @selected($activeDepartment === $dept)>{{ $dept }}</option>
                    @endforeach
                </select>
                @if ($activeDepartment !== 'all')
                    <a href="{{ route('page.posisi') }}" class="text-xs text-ink-soft hover:text-ink">Reset filter</a>
                @endif
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-2 xl:grid-cols-3">
            @foreach ($positions as $pos)
                @php
                    $total = array_sum($pos['weights']);
                    $totalColor =
                        abs($total - 100) < 0.01 ? 'text-success-700' : ($total == 0 ? 'text-ink-soft' : 'text-danger-600');
                    $totalBg =
                        abs($total - 100) < 0.01
                            ? 'bg-success-50 text-success-700 ring-success-500/20'
                            : ($total == 0
                                ? 'bg-canvas text-ink-soft ring-line'
                                : 'bg-danger-50 text-danger-700 ring-danger-500/20');
                    $statusVariant = $pos['status'] === 'Dibuka' ? 'success' : 'neutral';
                @endphp

                <div class="card flex h-full flex-col overflow-hidden">
                    <a href="{{ route('page.posisi.show', $pos['key']) }}"
                        class="block transition-colors hover:bg-canvas/60">
                        <div class="border-b border-line px-5 py-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-display font-semibold text-ink">{{ $pos['title'] }}</h3>
                                    <p class="mt-0.5 text-xs text-ink-soft">{{ $pos['department'] }}</p>
                                </div>
                                <x-badge :variant="$statusVariant" dot>{{ $pos['status'] }}</x-badge>
                            </div>
                            <p class="mt-2 text-xs text-ink-soft">
                                <span class="font-semibold text-ink">{{ $pos['applicants'] }}</span> pelamar aktif
                                · <span class="font-medium text-ink">{{ count($pos['skills']) }}</span> skills
                                · <span class="font-medium text-ink">{{ count($pos['requirements']) }}</span>
                                persyaratan
                            </p>
                        </div>

                        <div class="p-5">
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Bobot Evaluasi
                                </p>
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $totalBg }}">
                                    Total: {{ $total }}%
                                </span>
                            </div>
                            <div class="space-y-3">
                                @foreach ($pos['weights'] as $label => $value)
                                    <x-weight-bar :label="$label" :value="$value" />
                                @endforeach
                            </div>

                            @if ($total == 0)
                                <div
                                    class="mt-3 flex items-center gap-1.5 rounded-lg border border-dashed border-brand-200 bg-brand-50/60 px-3 py-2 text-xs text-brand-700">
                                    <x-icon name="alert" class="h-3.5 w-3.5" /> Bobot belum dikonfigurasi.
                                </div>
                            @elseif (abs($total - 100) > 0.01)
                                <div
                                    class="mt-3 flex items-center gap-1.5 rounded-lg bg-danger-50 px-3 py-2 text-xs text-danger-700 ring-1 ring-inset ring-danger-500/20">
                                    <x-icon name="alert" class="h-3.5 w-3.5" /> Total {{ $total }}% - harus
                                    100%.
                                </div>
                            @else
                                <div
                                    class="mt-3 flex items-center gap-1.5 rounded-lg bg-success-50 px-3 py-2 text-xs text-success-700 ring-1 ring-inset ring-success-500/20">
                                    <x-icon name="check-circle" class="h-3.5 w-3.5" /> Bobot valid.
                                </div>
                            @endif
                        </div>
                    </a>

                    <div class="mt-auto flex items-center gap-2 border-t border-line px-5 py-3">
                        <a href="{{ route('page.posisi.show', $pos['key']) }}"
                            class="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-lg border border-line px-3 text-xs font-medium text-ink-soft hover:bg-canvas hover:text-ink">
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" /> Lihat Detail
                        </a>
                    </div>
                </div>
            @endforeach

            <div @click="openModal()"
                class="flex h-full min-h-[300px] cursor-pointer items-center justify-center rounded-2xl border-2 border-dashed border-line transition-colors hover:border-brand-300 hover:bg-brand-50/30">
                <div class="text-center">
                    <x-icon name="plus" class="mx-auto h-8 w-8 text-ink-soft/40" />
                    <p class="mt-2 text-sm font-medium text-ink">Tambah Posisi Baru</p>
                    <p class="mt-1 text-xs text-ink-soft">Atur deskripsi dan bobot evaluasi</p>
                </div>
            </div>
        </div>

        {{-- Modal Tambah Posisi --}}
        <div x-show="open" x-cloak x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-ink/40 px-4 py-8"
            @click.self="closeModal()">

            <div x-show="open" x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="w-full max-w-5xl rounded-2xl bg-surface shadow-xl ring-1 ring-line">

                <div class="flex items-center justify-between border-b border-line px-6 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink">Tambah Posisi</h2>
                        <p class="text-xs text-ink-soft">Isi detail posisi dan konfigurasi bobot evaluasi</p>
                    </div>
                    <button @click="closeModal()"
                        class="grid h-8 w-8 place-items-center rounded-lg border border-line text-ink-soft hover:text-ink">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" action="{{ route('page.posisi.store') }}">
                    @csrf

                    <div class="space-y-6 px-6 py-5">

                        {{-- Info Dasar --}}
                        <div>
                            <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Informasi
                                Posisi</p>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold text-ink">Nama Posisi <span
                                            class="text-danger-600">*</span></label>
                                    <input type="text" name="name" value="{{ old('name') }}" required
                                        class="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                        placeholder="Contoh: Manager Operasional Restoran">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ink">Departemen <span
                                            class="text-danger-600">*</span></label>
                                    <input type="text" name="department" value="{{ old('department') }}" required
                                        class="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                        placeholder="Contoh: Operations">
                                </div>
                                <div class="flex items-end">
                                    <label class="flex cursor-pointer items-center gap-3">
                                        <div class="relative">
                                            <input type="checkbox" name="is_active" value="1"
                                                x-model="isActive" class="sr-only">
                                            <div :class="isActive ? 'bg-brand-400' : 'bg-line'"
                                                class="h-6 w-10 rounded-full transition-colors"></div>
                                            <div :class="isActive ? 'translate-x-4' : 'translate-x-0'"
                                                class="absolute left-1 top-1 h-4 w-4 rounded-full bg-white shadow transition-transform">
                                            </div>
                                        </div>
                                        <span class="text-sm font-medium text-ink">Status Aktif</span>
                                    </label>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold text-ink">Deskripsi Jabatan</label>
                                    <textarea name="job_description" rows="3"
                                        class="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                        placeholder="Tugas dan tanggung jawab utama posisi ini…">{{ old('job_description') }}</textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Skills --}}
                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Skills /
                                    Kompetensi</p>
                                <button type="button" @click="addSkill()"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-brand-700 hover:text-brand-800">
                                    <x-icon name="plus" class="h-3.5 w-3.5" /> Tambah
                                </button>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(sk, i) in skills" :key="i">
                                    <div class="flex items-center gap-2">
                                        <input type="text" :name="'skills[]'" x-model="skills[i]"
                                            class="flex-1 rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="Contoh: Restaurant Management">
                                        <button type="button" @click="removeSkill(i)"
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-line text-ink-soft hover:border-danger-300 hover:text-danger-600"
                                            x-show="skills.length > 1">
                                            <x-icon name="x" class="h-4 w-4" />
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <p class="mt-2 text-[11px] text-ink-soft">Skills ditampilkan sebagai tag pada card posisi.
                            </p>
                        </div>

                        {{-- Bobot Evaluasi --}}
                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Bobot
                                    Evaluasi</p>
                                <span :class="totalBg"
                                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset transition-colors">
                                    Total: <span x-text="total.toFixed(total % 1 === 0 ? 0 : 1)"></span>%
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs text-ink-soft">CV / Screening</label>
                                    <div class="relative">
                                        <input type="number" name="cv_weight" x-model="cvW" min="0"
                                            max="100" step="0.01"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 pr-7 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="0">
                                        <span
                                            class="pointer-events-none absolute right-3 top-2.5 text-xs text-ink-soft">%</span>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs text-ink-soft">Psikotes</label>
                                    <div class="relative">
                                        <input type="number" name="psychotest_weight" x-model="psychoW"
                                            min="0" max="100" step="0.01"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 pr-7 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="0">
                                        <span
                                            class="pointer-events-none absolute right-3 top-2.5 text-xs text-ink-soft">%</span>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs text-ink-soft">Tes Teknis</label>
                                    <div class="relative">
                                        <input type="number" name="technical_weight" x-model="techW" min="0"
                                            max="100" step="0.01"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 pr-7 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="0">
                                        <span
                                            class="pointer-events-none absolute right-3 top-2.5 text-xs text-ink-soft">%</span>
                                    </div>
                                </div>
                            </div>
                            <p x-show="total > 0 && Math.abs(total - 100) > 0.01"
                                class="mt-2 flex items-center gap-1.5 text-xs text-danger-700">
                                <x-icon name="alert" class="h-3.5 w-3.5" /> Total bobot harus 100% sebelum menyimpan
                            </p>
                            <p x-show="Math.abs(total - 100) < 0.01"
                                class="mt-2 flex items-center gap-1.5 text-xs text-success-700">
                                <x-icon name="check-circle" class="h-3.5 w-3.5" /> Total bobot tepat 100%
                            </p>

                            <div class="mt-4 border-t border-line pt-4">
                                <p class="mb-3 text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Threshold Minimum <span class="ml-1 font-normal normal-case text-ink-soft/60">(opsional)</span></p>
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label class="mb-1 block text-xs text-ink-soft">CV / Screening</label>
                                        <input type="number" name="cv_min_threshold" min="0" max="100" step="1"
                                            value="{{ old('cv_min_threshold') }}"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="–">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs text-ink-soft">Psikotes</label>
                                        <input type="number" name="psychotest_min_threshold" min="0" max="100" step="1"
                                            value="{{ old('psychotest_min_threshold') }}"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="–">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs text-ink-soft">Tes Teknis</label>
                                        <input type="number" name="technical_min_threshold" min="0" max="100" step="1"
                                            value="{{ old('technical_min_threshold') }}"
                                            class="w-full rounded-xl border border-line bg-canvas px-3 py-2.5 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="–">
                                    </div>
                                </div>
                                <p class="mt-1.5 text-[11px] text-ink-soft">Kandidat yang nilainya di bawah threshold ini otomatis tidak direkomendasikan.</p>
                            </div>
                        </div>

                        {{-- Persyaratan --}}
                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Persyaratan
                                </p>
                                <button type="button" @click="addReq()"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-brand-700 hover:text-brand-800">
                                    <x-icon name="plus" class="h-3.5 w-3.5" /> Tambah
                                </button>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(req, i) in requirements" :key="i">
                                    <div class="flex items-center gap-2">
                                        <input type="text" :name="'requirements[]'" x-model="requirements[i]"
                                            class="flex-1 rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                            placeholder="Contoh: Minimal S1 Manajemen">
                                        <button type="button" @click="removeReq(i)"
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-line text-ink-soft hover:border-danger-300 hover:text-danger-600"
                                            x-show="requirements.length > 1">
                                            <x-icon name="x" class="h-4 w-4" />
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                    </div>

                    <div class="flex items-center justify-end gap-3 rounded-b-2xl border-t border-line px-6 py-4">
                        <button type="button" @click="closeModal()"
                            class="inline-flex h-10 items-center rounded-xl border border-line px-4 text-sm font-medium text-ink-soft hover:text-ink">
                            Batal
                        </button>
                        <button type="submit" :disabled="total > 0 && Math.abs(total - 100) > 0.01"
                            :class="total > 0 && Math.abs(total - 100) > 0.01 ? 'cursor-not-allowed opacity-50' : ''"
                            class="inline-flex h-10 items-center gap-2 rounded-xl bg-ink px-5 text-sm font-semibold text-canvas hover:bg-ink/90 disabled:pointer-events-none">
                            <x-icon name="plus" class="h-4 w-4" />
                            Simpan Posisi
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</x-app-layout>
