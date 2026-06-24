<x-app-layout title="Knowledge Base" active="knowledge-base">

    @if (session('success'))
        <div
            class="mb-5 flex items-center gap-2 rounded-xl bg-success-50 px-4 py-3 text-sm font-medium text-success-700 ring-1 ring-inset ring-success-500/20">
            <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
            {{ session('success') }}
        </div>
    @endif

    <div x-data="{
        open: false,
        editMode: false,
        checkingDuplicate: false,
        duplicateInfo: null,
        selectedPositionId: '',
        selectedPositionName: '',
        category: '',
        title: '',
        content: '',

        get categoryLabel() {
            const labels = {
                job_description: 'Job Description',
                competency: 'Kompetensi',
                requirement: 'Persyaratan',
                evaluation_criteria: 'Kriteria'
            };
            return labels[this.category] || '';
        },

        get isDuplicate() { return !this.editMode && this.duplicateInfo !== null; },

        get submitLabel() {
            return (this.editMode || this.isDuplicate) ? 'Perbarui Konten' : 'Simpan Konten';
        },

        get modalTitle() {
            return this.editMode ? 'Edit Konten Knowledge Base' : 'Tambah Konten Knowledge Base';
        },

        get modalSubtitle() {
            return this.editMode
                ? 'Perubahan akan mereset status sinkronisasi ke Menunggu'
                : 'Konten akan disimpan dengan status Menunggu Sinkronisasi';
        },

        onPositionChange(e) {
            this.selectedPositionId = e.target.value;
            this.selectedPositionName = e.target.selectedIndex > 0
                ? e.target.options[e.target.selectedIndex].text
                : '';
            this.checkDuplicate();
        },

        onCategoryChange() {
            this.checkDuplicate();
        },

        async checkDuplicate() {
            if (!this.selectedPositionId || !this.category || this.editMode) {
                this.duplicateInfo = null;
                if (!this.editMode && this.category && this.selectedPositionName) {
                    this.title = this.categoryLabel + ' - ' + this.selectedPositionName;
                }
                return;
            }
            this.checkingDuplicate = true;
            try {
                const url = '{{ route('page.knowledge-base.check') }}?position_id=' +
                    encodeURIComponent(this.selectedPositionId) +
                    '&category=' + encodeURIComponent(this.category);
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (data.exists) {
                    this.duplicateInfo = data;
                    this.title   = data.title;
                    this.content = data.content;
                } else {
                    this.duplicateInfo = null;
                    this.title = this.categoryLabel + ' - ' + this.selectedPositionName;
                }
            } catch (e) {
                this.duplicateInfo = null;
            } finally {
                this.checkingDuplicate = false;
            }
        },

        openModal() {
            this.editMode         = false;
            this.duplicateInfo    = null;
            this.checkingDuplicate = false;
            this.selectedPositionId   = '';
            this.selectedPositionName = '';
            this.category = '';
            this.title    = '';
            this.content  = '';
            this.open = true;
            document.body.style.overflow = 'hidden';
        },

        openEdit(data) {
            this.editMode         = true;
            this.duplicateInfo    = null;
            this.checkingDuplicate = false;
            this.selectedPositionId   = data.position_id;
            this.selectedPositionName = data.position_name;
            this.category = data.category;
            this.title    = data.title;
            this.content  = data.content;
            this.open = true;
            document.body.style.overflow = 'hidden';
        },

        closeModal() {
            this.open = false;
            document.body.style.overflow = '';
        },
    }">

        <div class="mb-5 flex items-center justify-between">
            <p class="text-sm text-ink-soft">Kelola konten yang menjadi dasar evaluasi sistem. Setiap perubahan memicu
                re-indexing ke Qdrant via Django API.</p>
            <button @click="openModal()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-ink px-4 py-2.5 text-sm font-semibold text-canvas hover:bg-ink/90">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Konten
            </button>
        </div>

        {{-- Tab filter --}}
        @php
            $tabs = [
                'all'                => 'Semua',
                'job_description'    => 'Job Description',
                'competency'         => 'Kompetensi',
                'requirement'        => 'Persyaratan',
                'evaluation_criteria' => 'Kriteria',
            ];
        @endphp
        <div class="mb-3 flex items-center gap-1 overflow-x-auto rounded-xl border border-line bg-canvas p-1">
            @foreach ($tabs as $key => $label)
                @php
                    $params = array_filter([
                        'category' => $key !== 'all' ? $key : null,
                        'position' => $activePosition !== 'all' ? $activePosition : null,
                    ]);
                @endphp
                <a href="{{ route('page.knowledge-base', $params) }}"
                    @class([
                        'shrink-0 rounded-lg px-4 py-2 text-sm font-medium transition-colors',
                        'bg-surface shadow-sm ring-1 ring-line text-ink' => $activeCategory === $key,
                        'text-ink-soft hover:text-ink' => $activeCategory !== $key,
                    ])>{{ $label }}</a>
            @endforeach
        </div>

        {{-- Filter posisi --}}
        <div class="mb-5 flex items-center gap-3">
            <label class="text-xs font-medium text-ink-soft">Filter posisi:</label>
            <select onchange="window.location.href=this.value"
                class="rounded-xl border border-line bg-canvas px-3 py-2 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                @php $baseParams = $activeCategory !== 'all' ? ['category' => $activeCategory] : []; @endphp
                <option value="{{ route('page.knowledge-base', $baseParams) }}"
                    @selected($activePosition === 'all')>Semua Posisi</option>
                @foreach ($positions as $pos)
                    <option value="{{ route('page.knowledge-base', array_merge($baseParams, ['position' => $pos->id])) }}"
                        @selected($activePosition === $pos->id)>{{ $pos->name }}</option>
                @endforeach
            </select>
            @if ($activePosition !== 'all' || $activeCategory !== 'all')
                <a href="{{ route('page.knowledge-base') }}" class="text-xs text-ink-soft hover:text-ink">Reset filter</a>
            @endif
        </div>

        {{-- Konten list --}}
        @if (count($knowledgeBase) > 0)
            <div class="space-y-3">
                @foreach ($knowledgeBase as $kb)
                    @php
                        $sv = $kb['variant'] ?? 'neutral';
                        $typeColors = [
                            'Job Description' => 'bg-brand-50 text-brand-800 ring-brand-200',
                            'Kompetensi'      => 'bg-success-50 text-success-700 ring-success-500/20',
                            'Persyaratan'     => 'bg-info-50 text-info-700 ring-info-500/25',
                            'Kriteria'        => 'bg-canvas text-ink-soft ring-line',
                        ];
                        $typeColor = $typeColors[$kb['type']] ?? $typeColors['Kriteria'];
                    @endphp

                    <div class="card p-4">
                        <div class="flex items-start gap-3">
                            <div
                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-canvas ring-1 ring-inset ring-line">
                                <x-icon name="file" class="h-5 w-5 text-ink-soft" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="rounded-md px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $typeColor }}">{{ $kb['type'] }}</span>
                                    <x-badge :variant="$sv" dot>{{ $kb['status'] }}</x-badge>
                                </div>
                                <p class="mt-1 font-semibold text-ink">{{ $kb['title'] }}</p>
                                <p class="mt-0.5 text-xs text-ink-soft">
                                    Posisi: {{ $kb['position'] }} · Diperbarui {{ $kb['updated'] }}
                                    @if ($kb['chunks'] > 0)
                                        · {{ $kb['chunks'] }} chunk terindeks
                                    @endif
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                @if ($kb['status'] === 'Gagal')
                                    <button
                                        class="inline-flex h-8 items-center gap-1 rounded-lg border border-danger-500/30 bg-danger-50 px-2.5 text-xs font-semibold text-danger-700 hover:bg-danger-100">
                                        <x-icon name="refresh" class="h-3.5 w-3.5" /> Coba ulang
                                    </button>
                                @elseif ($kb['status'] === 'Proses')
                                    <span class="inline-flex items-center gap-1.5 text-xs text-info-700">
                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-info-500"></span> Sedang
                                        diproses…
                                    </span>
                                @elseif ($kb['status'] === 'Menunggu')
                                    <span class="inline-flex items-center gap-1.5 text-xs text-ink-soft">
                                        <span class="h-1.5 w-1.5 rounded-full bg-ink-soft/40"></span> Menunggu sync
                                    </span>
                                @endif
                                <button
                                    @click="openEdit(@js(['position_id' => $kb['position_id'], 'position_name' => $kb['position'], 'category' => $kb['category'], 'title' => $kb['title'], 'content' => $kb['content']]))"
                                    class="grid h-8 w-8 place-items-center rounded-lg border border-line text-ink-soft hover:text-ink">
                                    <x-icon name="edit" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border-2 border-dashed border-line py-12 text-center">
                <x-icon name="plus" class="mx-auto h-8 w-8 text-ink-soft/40" />
                <p class="mt-2 text-sm font-medium text-ink">Belum ada konten knowledge base</p>
                <p class="mt-1 text-xs text-ink-soft">Tambahkan Job Description, Kompetensi, Persyaratan, atau Kriteria
                </p>
                <button @click="openModal()"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Konten
                </button>
            </div>
        @endif

        {{-- Modal Tambah / Edit Konten --}}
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
                class="w-full max-w-2xl rounded-2xl bg-surface shadow-xl ring-1 ring-line">

                <div class="flex items-center justify-between border-b border-line px-6 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink" x-text="modalTitle"></h2>
                        <p class="text-xs text-ink-soft" x-text="modalSubtitle"></p>
                    </div>
                    <button @click="closeModal()"
                        class="grid h-8 w-8 place-items-center rounded-lg border border-line text-ink-soft hover:text-ink">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" action="{{ route('page.knowledge-base.store') }}">
                    @csrf

                    {{-- Always-present hidden inputs that carry position_id and category --}}
                    <input type="hidden" name="position_id" :value="selectedPositionId">
                    <input type="hidden" name="category" :value="category">

                    <div class="space-y-4 px-6 py-5">

                        {{-- Duplicate notice banner --}}
                        <div x-show="isDuplicate"
                            class="flex items-start gap-2 rounded-xl border border-brand-200 bg-brand-50/80 px-4 py-3">
                            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-brand-700" />
                            <div class="text-xs text-brand-800">
                                <strong>Konten sudah ada untuk kombinasi ini.</strong>
                                Form beralih ke mode Edit — field Judul dan Konten telah diisi dengan data yang ada.
                            </div>
                        </div>

                        {{-- Checking spinner --}}
                        <div x-show="checkingDuplicate"
                            class="flex items-center gap-2 text-xs text-ink-soft">
                            <span class="h-3 w-3 animate-spin rounded-full border-2 border-line border-t-ink-soft"></span>
                            Memeriksa duplikat…
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            {{-- Add mode: actual selects (no name — hidden inputs carry the values) --}}
                            <div x-show="!editMode">
                                <label class="mb-1 block text-xs font-semibold text-ink">Posisi <span
                                        class="text-danger-600">*</span></label>
                                <select @change="onPositionChange($event)"
                                    class="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                                    <option value="">Pilih posisi…</option>
                                    @foreach ($positions as $pos)
                                        <option value="{{ $pos->id }}">{{ $pos->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Edit mode: readonly position display --}}
                            <div x-show="editMode">
                                <label class="mb-1 block text-xs font-semibold text-ink">Posisi</label>
                                <div
                                    class="w-full rounded-xl border border-line bg-canvas/50 px-3.5 py-2.5 text-sm text-ink">
                                    <span x-text="selectedPositionName"></span>
                                </div>
                            </div>

                            {{-- Add mode: category select (no name) --}}
                            <div x-show="!editMode">
                                <label class="mb-1 block text-xs font-semibold text-ink">Kategori <span
                                        class="text-danger-600">*</span></label>
                                <select x-model="category" @change="onCategoryChange()"
                                    class="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                                    <option value="">Pilih kategori…</option>
                                    <option value="job_description">Job Description</option>
                                    <option value="competency">Kompetensi</option>
                                    <option value="requirement">Persyaratan</option>
                                    <option value="evaluation_criteria">Kriteria</option>
                                </select>
                            </div>

                            {{-- Edit mode: readonly category display --}}
                            <div x-show="editMode">
                                <label class="mb-1 block text-xs font-semibold text-ink">Kategori</label>
                                <div
                                    class="w-full rounded-xl border border-line bg-canvas/50 px-3.5 py-2.5 text-sm text-ink">
                                    <span x-text="categoryLabel"></span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="text-xs font-semibold text-ink">Judul <span
                                        class="text-danger-600">*</span></label>
                                <span x-show="!editMode && !isDuplicate"
                                    class="text-[11px] text-ink-soft">Auto-generate dari kategori + posisi</span>
                            </div>
                            <input type="text" name="title" x-model="title" required
                                class="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                placeholder="Judul konten (auto-generate atau isi manual)">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ink">Konten <span
                                    class="text-danger-600">*</span></label>
                            <textarea name="content" rows="8" required x-model="content"
                                class="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft/50 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100"
                                placeholder="Tulis konten knowledge base di sini. Konten ini akan digunakan sebagai dasar evaluasi AI untuk kandidat pada posisi yang dipilih."></textarea>
                        </div>

                        <div
                            class="flex items-start gap-2 rounded-xl border border-dashed border-brand-200 bg-brand-50/60 px-4 py-3">
                            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-brand-700" />
                            <p class="text-xs text-brand-800">Setelah disimpan, konten akan berstatus <strong>Menunggu
                                    Sinkronisasi</strong>. Sinkronisasi otomatis ke Qdrant akan tersedia setelah Django
                                API terhubung.</p>
                        </div>

                    </div>

                    <div class="flex items-center justify-end gap-3 rounded-b-2xl border-t border-line px-6 py-4">
                        <button type="button" @click="closeModal()"
                            class="inline-flex h-10 items-center rounded-xl border border-line px-4 text-sm font-medium text-ink-soft hover:text-ink">
                            Batal
                        </button>
                        <button type="submit"
                            class="inline-flex h-10 items-center gap-2 rounded-xl bg-ink px-5 text-sm font-semibold text-canvas hover:bg-ink/90">
                            <x-icon name="plus" class="h-4 w-4" x-show="!editMode && !isDuplicate" />
                            <x-icon name="edit" class="h-4 w-4" x-show="editMode || isDuplicate" />
                            <span x-text="submitLabel"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</x-app-layout>
