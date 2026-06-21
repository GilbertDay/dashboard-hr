# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

HR Recruitment Dashboard for **PT Cita Rasa Mendunia** — a Laravel 12 thesis project. UI-first phase: all pages use static data from `app/Support/SampleData.php` (no DB migrations needed yet). Uses SQLite for local dev and testing.

## Commands

**Full dev environment (server + queue + logs + vite HMR in one terminal):**
```bash
composer dev
```

**Individual services:**
```bash
php artisan serve          # HTTP server
npm run dev                # Vite HMR
php artisan queue:listen   # Queue worker
php artisan pail           # Log tail
```

**First-time setup:**
```bash
composer setup
```

**Tests:**
```bash
composer test              # Clears config cache then runs full suite
php artisan test --filter ExampleTest   # Run a single test by name
php artisan test tests/Feature/ExampleTest.php  # Run a single file
```

**Linting (Laravel Pint):**
```bash
./vendor/bin/pint          # Fix all files
./vendor/bin/pint --test   # Dry-run (check only)
```

**Frontend build:**
```bash
npm run build
```

## Architecture

Standard Laravel MVC structure. Key conventions for this project:

- **Database:** SQLite (`database/database.sqlite`) for local dev; tests use in-memory SQLite (`:memory:`) configured in `phpunit.xml`.
- **Frontend:** Vite + Tailwind CSS v4 (`@tailwindcss/vite` plugin). Entry points are `resources/css/app.css` and `resources/js/app.js`.
- **Routing:** `routes/web.php` for HTTP routes; `routes/console.php` for Artisan commands.
- **Testing:** PHPUnit with two suites — `tests/Unit/` and `tests/Feature/`. Feature tests run against in-memory SQLite; no external services needed.
- **Queues:** Default connection is `sync` in tests; configure a real driver in `.env` for production use.
- **Static data:** All pages pull from `app/Support/SampleData.php` via static methods (`candidates()`, `groupedCandidates()`, `positions()`, `knowledgeBase()`, `users()`).

---

## Routing & Pages

All routes are GET closures in `routes/web.php` — no controller class, data passed inline from `SampleData`.

| Route name | URL | View | Data passed | Fungsi halaman |
|---|---|---|---|---|
| — | `/` | redirect | — | Redirect ke dashboard |
| `page.login` | `/login` | `pages.login` | — | Halaman login standalone (tanpa sidebar); form AU, belum ada logika auth |
| `page.dashboard` | `/dashboard` | `pages.dashboard` | `candidates`, `positions`, `knowledgeBase` | Overview rekrutmen: 4 stat card (total kandidat, posisi aktif, menunggu asesmen, highly recommended), funnel 3 tahap dengan progress bar, tabel 6 kandidat terbaru, status indexing Knowledge Base |
| `page.ranking-awal` | `/ranking-awal` | `pages.ranking-awal` | `groupedCandidates`, `positions` | **Tahap 1 — Screening CV.** Daftar kandidat dikelompokkan per posisi; tiap posisi punya featured card (rank #1) + 4 kartu biasa; filter bar (posisi/urutan/kategori); tombol "Loloskan ke asesmen" |
| `page.asesmen` | `/asesmen` | `pages.asesmen` | `groupedCandidates`, `positions` | **Tahap 2 — Input Asesmen.** Form input skor psikotes/teknis/wawancara per kandidat yang lolos (bukan Not Recommended); dikelompokkan per posisi; banner bobot evaluasi (peringatan jika belum dikonfigurasi); tombol "Simpan Skor" |
| `page.ranking-akhir` | `/ranking-akhir` | `pages.ranking-akhir` | `groupedCandidates`, `positions` | **Tahap 3 — Ranking Akhir.** Hasil scoring final dikelompokkan per posisi; mini summary (Highly/Recommended/Not count); breakdown bar skor per komponen; reasoning final AI; rekomendasi posisi alternatif; tombol export PDF/Excel |
| `page.rekap` | `/rekap` | `pages.rekap` | `candidates`, `positions` | **Rekap & Insight.** Tabel 15 kandidat semua posisi dengan semua kolom skor; AI insight card per posisi (3 kartu) dengan ringkasan narasi evaluasi |
| `page.knowledge-base` | `/knowledge-base` | `pages.knowledge-base` | `knowledgeBase`, `positions` | Manajemen Knowledge Base untuk AI: tab filter (Semua/Job Description/Kompetensi/Persyaratan/Kriteria); kartu konten dengan status indexing (Terindeks/Proses/Gagal); tombol upload/edit |
| `page.posisi` | `/posisi` | `pages.posisi` | `positions` | Konfigurasi posisi dan bobot evaluasi; card per posisi berisi skills, persyaratan, weight-bar 4 komponen (CV/Psikotes/Teknis/Wawancara); indikator validasi (belum dikonfigurasi/error/valid 100%); tombol "Edit Bobot" |
| `page.pengguna` | `/pengguna` | `pages.pengguna` | `users` | Manajemen pengguna HR; tabel user (nama, peran, email); activity log dengan ikon per entri |

---

## Design System & Warna

Font: **Syne** (display/heading) + **Plus Jakarta Sans** (body). Dimuat dari `fonts.bunny.net`.

Token didefinisikan di blok `@theme` dalam `resources/css/app.css`:

## Interactive
Using Apline JS and Tailwind CSS v4 (`@tailwindcss/vite` plugin).

### Brand (Gold — #ddb449)

| Token | Hex | Penggunaan |
|---|---|---|
| `brand-50` | `#fdf9ec` | Background ringan, hover state |
| `brand-100` | `#f8efc9` | Avatar background, badge background |
| `brand-200` | `#f2e09b` | Border aksen, dashed border |
| `brand-300` | `#e9cb66` | Border fokus input |
| `brand-400` | `#ddb449` | **Warna brand utama** — progress bar, tombol aksi, accent |
| `brand-500` | `#d2a233` | Hover state brand button |
| `brand-600` | `#b9852a` | — |
| `brand-700` | `#966426` | Teks aksen brand, label AI insight |
| `brand-800` | `#7c5025` | Teks di atas brand-100 background |
| `brand-900` | `#6a4322` | Teks bold di atas brand-50 background |
| `brand-950` | `#3d2410` | — |

### Warm Neutrals

| Token | Hex | Penggunaan |
|---|---|---|
| `canvas` | `#fbfaf7` | Background halaman, latar tabel header |
| `surface` | `#ffffff` | Background card (`.card`), input |
| `line` | `#ece9e1` | Border default, divider |
| `line-strong` | `#ddd8cb` | Border lebih tegas |
| `ink` | `#1c1a15` | Teks utama, heading |
| `ink-soft` | `#6b6657` | Teks sekunder, label, placeholder |
| `ink-faint` | `#9b9584` (66% opacity) | Teks sangat samar |

### Status Colors

| Kelompok | Token | Hex | Arti |
|---|---|---|---|
| **Success** (olive green) | `success-50` | `#f1f5ea` | Background badge Highly Recommended |
| | `success-500` | `#6f8a3f` | Warna bar progress Tahap 3 |
| | `success-700` | `#4f6529` | Teks badge, ikon success |
| **Info** (gold muted) | `info-50` | `#fdf9ec` | Background badge Recommended |
| | `info-500` | `#c79330` | — |
| | `info-700` | `#8a6420` | Teks badge Recommended |
| **Danger** (brick red) | `danger-50` | `#fbf0ec` | Background badge Not Recommended |
| | `danger-500` | `#b4543a` | — |
| | `danger-700` | `#8a3d29` | Teks badge Not Recommended, pesan error bobot |

### Komponen Global

- **`.card`** — `bg-surface border border-line rounded-2xl` + shadow halus; dipakai di semua kartu konten
- **`font-display`** — utility untuk mengaktifkan font Syne (`var(--font-display)`)

---

## Blade Components

Semua di `resources/views/components/`:

| Komponen | Props utama | Fungsi |
|---|---|---|
| `x-app-layout` | `title`, `active`, `stage` | Layout utama: sidebar + topbar + slot konten |
| `x-icon` | `name`, `class` | SVG icon inline dari lookup array (~25 ikon) |
| `x-badge` | `variant`, `dot` | Pill status: success/info/danger/neutral/brand |
| `x-stat-card` | `label`, `value`, `icon`, `trend`, `trendUp`, `caption` | Kartu metrik di dashboard |
| `x-score-ring` | `score`, `size`, `label` | Cincin SVG CV Match Score (hijau≥80, gold≥60, merah<60) |
| `x-weight-bar` | `label`, `value` | Bar horizontal bobot evaluasi 0–100% |
| `x-section-header` | `title`, `subtitle`, slot `actions` | Header seksi dengan slot untuk tombol aksi |
| `x-candidate-card` | `candidate`, `featured` | Kartu kandidat lengkap: rank, avatar, skor, reasoning AI, alt posisi, tombol aksi |

---

## Static Data (`app/Support/SampleData.php`)

| Method | Return | Isi |
|---|---|---|
| `candidates()` | `array[]` | 15 kandidat flat (3 posisi × 5 kandidat) |
| `groupedCandidates()` | `array<string, array[]>` | Kandidat dikelompokkan by `positionKey` |
| `positions()` | `array[]` | 3 posisi: Manager Operasional Restoran, Crew Store, Cook Resto — bobot semua `0` (belum dikonfigurasi) |
| `knowledgeBase()` | `array[]` | 7 entri KB dengan status Terindeks/Proses/Gagal |
| `users()` | `array[]` | 3 user HR (1 Admin, 2 Staff) |

Posisi keys: `manager-operasional`, `crew-store`, `cook-resto`.
