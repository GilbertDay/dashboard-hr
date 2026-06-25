<x-app-layout title="Log Aktivitas" active="aktivitas">

    @php
        $moduleLabels = [
            'posisi' => 'Posisi',
            'knowledge_base' => 'Knowledge Base',
            'pengguna' => 'Pengguna',
            'asesmen' => 'Asesmen',
            'final_scoring' => 'Final Scoring',
        ];
        $moduleVariants = [
            'posisi' => 'info',
            'knowledge_base' => 'brand',
            'pengguna' => 'neutral',
            'asesmen' => 'success',
            'final_scoring' => 'brand',
        ];
        $actionLabels = [
            'create' => 'Tambah',
            'update' => 'Ubah',
            'delete' => 'Hapus',
            'input' => 'Input',
            'trigger' => 'Trigger',
        ];
        $actionVariants = [
            'create' => 'success',
            'update' => 'info',
            'delete' => 'danger',
            'input' => 'brand',
            'trigger' => 'brand',
        ];
        $isAdmin = auth()->user()->role === 'admin';
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-soft">
            @if ($isAdmin)
                Semua aktivitas pengguna HR yang dicatat sistem.
            @else
                Riwayat aktivitas Anda dalam sistem.
            @endif
        </p>

        @if ($isAdmin && $users->count() > 0)
            <form method="GET" action="{{ route('page.aktivitas') }}" class="flex items-center gap-2">
                <label class="text-xs font-medium text-ink-soft">Filter pengguna:</label>
                <select name="user_id" onchange="this.form.submit()"
                    class="rounded-xl border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="">Semua Pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(request('user_id') === $u->id)>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="card overflow-hidden">
        @if ($logs->isEmpty())
            <div class="flex flex-col items-center justify-center gap-2 py-16 text-center">
                <span class="text-ink-soft/40"><x-icon name="clock" class="h-10 w-10" /></span>
                <p class="text-sm font-medium text-ink-soft">Belum ada aktivitas tercatat.</p>
            </div>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr
                        class="border-b border-line bg-canvas text-left text-[11px] font-semibold uppercase tracking-wide text-ink-soft">
                        <th class="px-5 py-3">Waktu</th>
                        @if ($isAdmin)
                            <th class="px-5 py-3">Pengguna</th>
                        @endif
                        <th class="px-5 py-3">Modul</th>
                        <th class="px-5 py-3">Aksi</th>
                        <th class="px-5 py-3">Deskripsi</th>
                        <th class="px-5 py-3 hidden md:table-cell">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($logs as $log)
                        <tr class="hover:bg-canvas/60">
                            <td class="px-5 py-4 font-mono text-xs text-ink-soft whitespace-nowrap">
                                {{ $log->created_at->format('d M Y') }}<br>
                                <span class="text-ink-soft/60">{{ $log->created_at->format('H:i') }}</span>
                            </td>
                            @if ($isAdmin)
                                <td class="px-5 py-4">
                                    @if ($log->user)
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-100 text-[11px] font-semibold text-brand-800">
                                                {{ collect(explode(' ', $log->user->name))->take(2)->map(fn($w) => strtoupper($w[0]))->implode('') }}
                                            </div>
                                            <span class="font-medium text-ink">{{ $log->user->name }}</span>
                                        </div>
                                    @else
                                        <span class="text-ink-soft/50">-</span>
                                    @endif
                                </td>
                            @endif
                            <td class="px-5 py-4">
                                <x-badge :variant="$moduleVariants[$log->module] ?? 'neutral'">
                                    {{ $moduleLabels[$log->module] ?? $log->module }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-4">
                                <x-badge :variant="$actionVariants[$log->action] ?? 'neutral'">
                                    {{ $actionLabels[$log->action] ?? $log->action }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-4 text-ink-soft">{{ $log->description }}</td>
                            <td class="px-5 py-4 hidden md:table-cell font-mono text-xs text-ink-soft/60">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($logs->hasPages())
                <div class="border-t border-line px-5 py-4">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>

</x-app-layout>
