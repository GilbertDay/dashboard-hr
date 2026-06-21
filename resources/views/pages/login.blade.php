<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Cita Rasa HR</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=syne:400,500,600,700,800&family=plus-jakarta-sans:400,500,600,700"
        rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Brand panel --}}
        <div class="relative hidden flex-col justify-between overflow-hidden bg-ink p-12 text-canvas lg:flex">
            <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-brand-400/20 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-brand-500/10 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <div class="grid h-11 w-11 place-items-center rounded-xl bg-brand-400 text-ink">
                    <span class="font-display text-lg font-semibold">CR</span>
                </div>
                <div>
                    <p class="font-display text-base font-semibold">Cita Rasa</p>
                    <p class="text-xs text-canvas/60">HR Decision Support</p>
                </div>
            </div>

            <div class="relative max-w-md">
                <p
                    class="mb-3 inline-flex items-center gap-2 rounded-full bg-canvas/10 px-3 py-1 text-xs font-medium text-brand-200 ring-1 ring-canvas/15">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span> Sistem Pendukung Keputusan Rekrutmen
                </p>
                <h1 class="font-display text-4xl font-semibold leading-tight tracking-tight">
                    Keputusan rekrutmen yang transparan, didukung AI.
                </h1>
                <p class="mt-4 text-canvas/60">
                    Kelola knowledge base, tinjau ranking kandidat beserta reasoning, dan susun rekomendasi akhir -
                    keputusan tetap di tangan Anda.
                </p>
            </div>

            <div class="relative flex items-center gap-6 text-sm text-canvas/50">
                <span>PT Cita Rasa Mendunia</span>
                <span class="h-1 w-1 rounded-full bg-canvas/30"></span>
                <span>Tahap 1 · 2 · 3</span>
            </div>
        </div>

        {{-- Form panel --}}
        <div class="flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="grid h-10 w-10 place-items-center rounded-xl bg-brand-400 text-ink">
                        <span class="font-display text-base font-semibold">CR</span>
                    </div>
                    <p class="font-display text-base font-semibold text-ink">Cita Rasa HR</p>
                </div>

                <h2 class="font-display text-2xl font-semibold tracking-tight text-ink">Selamat datang kembali</h2>
                <p class="mt-1 text-sm text-ink-soft">Masuk untuk melanjutkan ke dashboard HR.</p>

                <form action="{{ route('login') }}" method="POST" class="mt-8 space-y-4">
                    @csrf

                    @if ($errors->any())
                        <div
                            class="rounded-xl border border-danger-500/30 bg-danger-50 px-4 py-3 text-sm text-danger-700">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-ink">Email kerja</label>
                        <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required
                            class="h-11 w-full rounded-xl border @error('email') border-danger-500 @else border-line @enderror bg-surface px-3.5 text-sm text-ink placeholder:text-ink-soft/60 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    </div>
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label class="block text-sm font-medium text-ink">Kata sandi</label>
                        </div>
                        <input type="password" name="password" autocomplete="current-password" required
                            class="h-11 w-full rounded-xl border border-line bg-surface px-3.5 text-sm text-ink focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    </div>

                    <label class="flex items-center gap-2 text-sm text-ink-soft">
                        <input type="checkbox" name="remember"
                            class="h-4 w-4 rounded border-line text-brand-500 focus:ring-brand-200">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit"
                        class="mt-2 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-ink text-sm font-semibold text-canvas transition-colors hover:bg-ink/90">
                        Masuk ke Dashboard <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-ink-soft">
                    Akses dibatasi untuk tim HR PT Cita Rasa Mendunia.
                </p>
            </div>
        </div>
    </div>
</body>

</html>
