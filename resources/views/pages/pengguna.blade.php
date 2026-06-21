<x-app-layout title="Pengguna" active="pengguna">

    <div class="mb-5 flex items-center justify-between">
        <p class="text-sm text-ink-soft">Kelola akun HR dan hak akses. Aktivitas sensitif dicatat secara otomatis.</p>
        <button
            class="inline-flex items-center gap-1.5 rounded-xl bg-ink px-4 py-2.5 text-sm font-semibold text-canvas hover:bg-ink/90">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna
        </button>
    </div>

    {{-- Role legend --}}
    <div class="mb-5 flex flex-wrap items-center gap-3 text-xs text-ink-soft">
        <span class="font-medium text-ink">Hak Akses:</span>
        <span
            class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 font-semibold text-brand-900 ring-1 ring-inset ring-brand-200">HR
            Admin - Kelola KB, atur bobot, kelola posisi</span>
        <span
            class="inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-1 font-semibold text-ink-soft ring-1 ring-inset ring-line">HR
            Staff - Lihat ranking, input skor tes</span>
    </div>

    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr
                    class="border-b border-line bg-canvas text-left text-[11px] font-semibold uppercase tracking-wide text-ink-soft">
                    <th class="px-5 py-3">Pengguna</th>
                    <th class="px-5 py-3">Email</th>
                    <th class="px-5 py-3">Peran</th>
                    <th class="px-5 py-3">Terakhir Aktif</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($users as $user)
                    <tr class="hover:bg-canvas/60">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-100 font-display text-sm font-semibold text-brand-800">
                                    {{ $user['initials'] }}</div>
                                <span class="font-semibold text-ink">{{ $user['name'] }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-ink-soft">{{ $user['email'] }}</td>
                        <td class="px-5 py-4">
                            <x-badge :variant="$user['role'] === 'HR Admin' ? 'brand' : 'neutral'">{{ $user['role'] }}</x-badge>
                        </td>
                        <td class="px-5 py-4 text-ink-soft">{{ $user['lastActive'] }}</td>
                        <td class="px-5 py-4 text-right">
                            <button
                                class="inline-flex items-center gap-1 rounded-lg border border-line px-2.5 py-1.5 text-xs font-medium text-ink-soft hover:text-ink">
                                <x-icon name="edit" class="h-3.5 w-3.5" /> Edit
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Activity log --}}
    <div class="mt-8">
        <x-section-header title="Log Aktivitas Sensitif"
            subtitle="Perubahan knowledge base, bobot, dan akun pengguna" />
        <div class="card divide-y divide-line overflow-hidden">
            @foreach ([['user' => 'Rani Anggita', 'action' => 'Memperbarui bobot evaluasi - Sous Chef', 'time' => '3 jam lalu', 'icon' => 'scale'], ['user' => 'Rani Anggita', 'action' => 'Menambah konten Knowledge Base - Kompetensi Sous Chef', 'time' => '3 hari lalu', 'icon' => 'book'], ['user' => 'Bayu Saputra', 'action' => 'Menginput skor asesmen - Andra Wijaya', 'time' => '4 hari lalu', 'icon' => 'edit'], ['user' => 'Rani Anggita', 'action' => 'Menghapus Knowledge Base - JD lama Restaurant Manager', 'time' => '1 minggu lalu', 'icon' => 'alert']] as $log)
                <div class="flex items-center gap-3 px-4 py-3 text-sm">
                    <span
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-canvas ring-1 ring-inset ring-line text-ink-soft">
                        <x-icon :name="$log['icon']" class="h-4 w-4" />
                    </span>
                    <p class="flex-1 text-ink-soft">
                        <span class="font-semibold text-ink">{{ $log['user'] }}</span> · {{ $log['action'] }}
                    </p>
                    <span class="shrink-0 text-xs text-ink-soft">{{ $log['time'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

</x-app-layout>
