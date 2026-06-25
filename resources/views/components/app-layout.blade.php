@props([
    'title' => 'Dashboard',
    'active' => 'dashboard',
    'stage' => null,
])

@php
    $nav = [
        'Operasional' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'page.dashboard', 'icon' => 'grid'],
            ['key' => 'ranking-awal', 'label' => 'Ranking Awal', 'route' => 'page.ranking-awal', 'icon' => 'list', 'tag' => 'Tahap 1'],
            ['key' => 'asesmen', 'label' => 'Input Asesmen', 'route' => 'page.asesmen', 'icon' => 'edit', 'tag' => 'Tahap 2'],
            ['key' => 'ranking-akhir', 'label' => 'Ranking Akhir', 'route' => 'page.ranking-akhir', 'icon' => 'award', 'tag' => 'Tahap 3'],
            ['key' => 'rekap', 'label' => 'Rekap & Insight', 'route' => 'page.rekap', 'icon' => 'chart'],
        ],
        'Konfigurasi' => [
            ['key' => 'knowledge-base', 'label' => 'Knowledge Base', 'route' => 'page.knowledge-base', 'icon' => 'book'],
            ['key' => 'posisi', 'label' => 'Posisi & Bobot', 'route' => 'page.posisi', 'icon' => 'scale'],
            ['key' => 'pengguna', 'label' => 'Pengguna', 'route' => 'page.pengguna', 'icon' => 'users'],
        ],
        'Sistem' => [
            ['key' => 'aktivitas', 'label' => 'Log Aktivitas', 'route' => 'page.aktivitas', 'icon' => 'clock', 'public' => true],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Cita Rasa HR</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=syne:400,500,600,700,800&family=plus-jakarta-sans:400,500,600,700" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-ink antialiased">
    <div class="flex min-h-screen"
         x-data="{ sidebarOpen: false }"
         @resize.window.debounce.200ms="if (window.innerWidth >= 1024) sidebarOpen = false">

        {{-- Mobile backdrop --}}
        <div x-cloak
             x-show="!isDesktop && sidebarOpen"
             @click="sidebarOpen = false"
             x-transition:enter="transition-opacity duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-20 bg-ink/40"></div>

        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-30 flex w-[264px] flex-col border-r border-line bg-surface transition-transform duration-200 lg:translate-x-0">
            <div class="flex items-center gap-3 px-6 py-6">
                <div class="grid h-10 w-10 place-items-center rounded-xl bg-brand-400 text-ink shadow-sm">
                    <span class="font-display text-lg font-semibold leading-none">CR</span>
                </div>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="font-display text-[15px] font-semibold text-ink">Cita Rasa</p>
                    <p class="text-xs text-ink-soft">HR Decision Support</p>
                </div>
                <button @click="sidebarOpen = false"
                        class="lg:hidden grid h-8 w-8 place-items-center rounded-lg text-ink-soft transition-colors hover:bg-canvas hover:text-ink">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>

            <nav class="flex-1 space-y-7 overflow-y-auto px-4 py-2">
                @php $authUser = auth()->user(); @endphp
                @foreach ($nav as $group => $items)
                    @php
                        // Filter items based on privilege
                        $visibleItems = [];
                        if ($authUser) {
                            foreach ($items as $item) {
                                if (! empty($item['public']) || $authUser->hasPrivilege($item['key'])) {
                                    $visibleItems[] = $item;
                                }
                            }
                        }
                    @endphp

                    @if (count($visibleItems) > 0)
                        <div>
                            <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-soft/70">{{ $group }}</p>
                            <ul class="space-y-1">
                                @foreach ($visibleItems as $item)
                                    @php $isActive = $active === $item['key']; @endphp
                                    <li>
                                        <a href="{{ route($item['route']) }}"
                                           @class([
                                               'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors',
                                               'bg-brand-50 font-semibold text-brand-900 ring-1 ring-brand-200' => $isActive,
                                               'text-ink-soft hover:bg-canvas hover:text-ink' => ! $isActive,
                                           ])>
                                            <span @class(['text-brand-600' => $isActive, 'text-ink-soft group-hover:text-ink' => ! $isActive])>
                                                <x-icon :name="$item['icon']" />
                                            </span>
                                            <span class="flex-1">{{ $item['label'] }}</span>
                                            @if (! empty($item['tag']))
                                                <span class="rounded-md bg-canvas px-1.5 py-0.5 text-[10px] font-medium text-ink-soft ring-1 ring-line">{{ $item['tag'] }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="border-t border-line p-4">
                <div class="flex items-center gap-3 rounded-xl px-2 py-2">
                    @php
                        $authUser = auth()->user();
                        $initials = collect(explode(' ', $authUser->name))->take(2)->map(fn($w) => strtoupper($w[0]))->implode('');
                        $roleLabel = $authUser->role === 'admin' ? 'HR Admin' : 'HR Staff';
                    @endphp
                    <div class="grid h-9 w-9 place-items-center rounded-full bg-brand-100 text-sm font-semibold text-brand-800">{{ $initials }}</div>
                    <div class="min-w-0 flex-1 leading-tight">
                        <p class="truncate text-sm font-semibold text-ink">{{ $authUser->name }}</p>
                        <p class="truncate text-xs text-ink-soft">{{ $roleLabel }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-ink-soft transition-colors hover:text-danger-500" title="Keluar">
                            <x-icon name="logout" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main --}}
        <div class="flex min-h-screen flex-1 flex-col lg:pl-[264px]">
            {{-- Topbar --}}
            <header class="sticky top-0 z-20 border-b border-line bg-canvas/80 backdrop-blur-md">
                <div class="flex items-center gap-3 px-6 py-4 lg:px-9">
                    {{-- Hamburger (mobile only) --}}
                    <button @click="sidebarOpen = !sidebarOpen"
                            class="lg:hidden grid h-10 w-10 flex-shrink-0 place-items-center rounded-xl border border-line bg-surface text-ink-soft transition-colors hover:text-ink">
                        <x-icon name="menu" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 text-xs text-ink-soft">
                            <span>HR Dashboard</span>
                            <span class="text-ink-soft/40">/</span>
                            <span class="font-medium text-ink">{{ $title }}</span>
                        </div>
                        <h1 class="font-display text-2xl font-semibold tracking-tight text-ink">{{ $title }}</h1>
                    </div>

                    @if ($stage)
                        <span class="hidden items-center gap-2 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-800 ring-1 ring-brand-200 sm:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>{{ $stage }}
                        </span>
                    @endif

                    <label class="relative hidden items-center md:flex">
                        <span class="pointer-events-none absolute left-3 text-ink-soft"><x-icon name="search" /></span>
                        <input type="text" placeholder="Cari kandidat…"
                               class="h-10 w-56 rounded-xl border border-line bg-surface pl-9 pr-3 text-sm text-ink placeholder:text-ink-soft/60 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    </label>

                    <button class="grid h-10 w-10 place-items-center rounded-xl border border-line bg-surface text-ink-soft transition-colors hover:text-ink">
                        <x-icon name="bell" />
                    </button>
                </div>
            </header>

            <main class="flex-1 px-6 py-7 lg:px-9 lg:py-9">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
