# CLAUDE.md — dashboard-hr (Laravel)

## Konteks Proyek

Repo ini adalah **HR Dashboard** berbasis Laravel untuk sistem pendukung keputusan rekrutmen berbasis LLM + RAG. Repo ini adalah **antarmuka HR + sistem pencatat data yang diinput/dikonfigurasi manusia**. Semua pekerjaan AI (CV processing, embedding, retrieval RAG, scoring, rekomendasi) **TIDAK** dikerjakan di sini — repo ini memanggil API Django (`api-recruitment`) untuk itu.

Pembagian peran inti:
- **Laravel (repo ini)** = UI HR + CRUD data konfigurasi + input skor manual + menampilkan hasil.
- **Django (`api-recruitment`)** = mesin AI; membaca konfigurasi dari sini, menulis hasil AI.
- **Next.js (portal pelamar)** = submit lamaran + CV PDF, langsung ke Django (di luar repo ini).

## Yang DIKERJAKAN repo ini

1. **Autentikasi & manajemen HR user** (`hr_users`).
2. **Manajemen Knowledge Base** — form terstruktur per kategori per posisi (CRUD `knowledge_base_contents`). Input bukan upload PDF/DOCX, melainkan form text per field. Setelah simpan, **trigger sync ke Django** agar di-embed & di-upsert ke Qdrant.
3. **Manajemen Posisi** (CRUD `positions`).
4. **Konfigurasi bobot & threshold evaluasi**: `evaluation_weights` (override per posisi) dan `system_settings` (default global). Termasuk mengatur `weight_tes_teknis = 0` untuk posisi tanpa tes teknis (bobot dialihkan proporsional ke CV + Psikotes, total tetap 100%).
5. **HR override kategori knowledge base hasil AI** — wajib disertai justifikasi tertulis (mandatory).
6. **Monitoring proses screening** — menampilkan hasil Tahap 1 (read `initial_screening_results`).
7. **Input skor asesmen Tahap 2** — psikotes & tes teknis (tulis ke `assessment_results`).
8. **Trigger Tahap 3 (Final Scoring)** — panggil API Django setelah skor asesmen lengkap.
9. **Dashboard tampilan hasil**: Ranking Awal, Rekap Hasil Tes, Ranking Akhir, AI Reasoning & Insight, Rekomendasi kandidat untuk **Interview HR**, dan Rekomendasi Posisi Alternatif (khusus kandidat Not Recommended).

## Yang TIDAK dikerjakan repo ini

Jangan implementasikan di sini — ini milik Django: pemrosesan CV PDF / Gemini, generate embedding (nomic-embed-text), operasi Qdrant (upsert/search), retrieval RAG, LLM evaluation, perhitungan scoring & logika threshold (Option B), generate rekomendasi posisi alternatif. Semua diakses via HTTP call ke `api-recruitment`.

## Kepemilikan Tabel (PostgreSQL bersama)

| Tabel | Repo ini | Keterangan |
|---|---|---|
| `hr_users` | **TULIS** | Auth HR |
| `positions` | **TULIS** | CRUD posisi |
| `evaluation_weights` | **TULIS** | Bobot + threshold per posisi |
| `system_settings` | **TULIS** | Default global (threshold dll) |
| `knowledge_base_contents` | **TULIS** | Content & metadata form; `sync_status` di-update Django |
| `assessment_results` | **TULIS** | Skor psikotes & tes teknis (Tahap 2) |
| `candidates` | baca | Dibuat Django saat submit lamaran |
| `applications` | baca | Dibuat Django |
| `cv_profiles` | baca | `cv_refined` hasil LLM, dibuat Django |
| `initial_screening_results` | baca | Hasil Tahap 1, dibuat Django |
| `final_results` | baca | Hasil Tahap 3, dibuat Django |
| `alternative_positions` | baca | Dibuat Django (hanya utk Not Recommended) |

## Kontrak API ke Django (`api-recruitment`)

Laravel memanggil Django pada titik-titik berikut:

1. **Sync Knowledge Base** — setelah HR simpan/update satu baris `knowledge_base_contents`:
   `POST {DJANGO_URL}/api/knowledge-base/sync` (kirim `position_id` + `category` atau `kb_content_id`). Django meng-embed, upsert ke Qdrant, lalu update `sync_status`, `chunk_count`, `qdrant_point_ids`, `last_synced_at`. UI menampilkan status: `pending / processing / indexed / failed`.
2. **Trigger Final Scoring (Tahap 3)** — setelah skor asesmen lengkap:
   `POST {DJANGO_URL}/api/final-scoring/{application_id}`. Django menghitung skor akhir + Option B, menulis `final_results`, dan (jika Not Recommended) `alternative_positions`. Laravel menampilkan hasilnya.

## Aturan & Prinsip Penting

- **Unique constraint `(position_id, category)`** pada `knowledge_base_contents`: input ulang kategori yang sama untuk posisi yang sama harus **UPDATE**, bukan INSERT — untuk mencegah konteks RAG yang saling bertentangan.
- Threshold per komponen hanya relevan untuk komponen berbobot > 0. Posisi tanpa tes teknis → `weight_tes_teknis = 0`.
- Output sistem adalah **rekomendasi kandidat untuk diundang ke Interview HR**, BUKAN keputusan terima/tolak final. Interview HR, Interview User, dan Offering berjalan manual di luar sistem.
- Semua call ke Django harus menangani kegagalan (timeout / model unavailable) dengan baik dan menampilkan status ke HR.

## Design System

- **Primary color**: `#ddb449` (Golden Amber)
- **Typography**: Plus Jakarta Sans (headings), Inter (body), JetBrains Mono (skor/angka)
