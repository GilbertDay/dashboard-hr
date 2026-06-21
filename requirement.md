# PRD - HR Dashboard (Sistem Pendukung Keputusan Rekrutmen)

**Produk:** HR Dashboard untuk Sistem Otomasi Rekrutmen Berbasis LLM + RAG
**Komponen:** Dashboard HR (Laravel)
**Studi Kasus:** PT Cita Rasa Mendunia
**Versi Dokumen:** 1.0
**Status:** Draft

---

## 1. Ringkasan Produk

HR Dashboard adalah antarmuka kerja utama tim Human Resource (HR) dalam sistem pendukung keputusan rekrutmen. Dashboard ini **tidak** menjalankan proses LLM, RAG, maupun embedding secara langsung; seluruh proses AI dijalankan oleh Django API. HR Dashboard berperan sebagai lapisan presentasi dan orkestrasi: mengelola knowledge base rekrutmen, menampilkan hasil screening dan ranking yang diproduksi sistem, menerima input skor asesmen dari HR, serta menyajikan rekomendasi akhir beserta reasoning sebagai bahan keputusan.

Prinsip utama: sistem **membantu**, bukan menggantikan keputusan HR. Keputusan akhir tetap berada di tangan manusia.

---

## 2. Tujuan Produk

| No | Tujuan | Indikator Keberhasilan |
|----|--------|------------------------|
| T1 | Memusatkan pengelolaan knowledge base rekrutmen | HR dapat membuat/mengubah job description, kompetensi, persyaratan, kriteria, dan bobot tanpa intervensi developer |
| T2 | Menyajikan ranking awal kandidat secara transparan | Setiap kandidat memiliki skor + reasoning yang dapat dibaca HR |
| T3 | Memfasilitasi input skor asesmen lanjutan | HR dapat menginput skor psikotes, tes teknis, dan wawancara dengan validasi |
| T4 | Menyajikan ranking akhir + rekomendasi kelayakan | Output dikategorikan Highly Recommended / Recommended / Not Recommended dengan reasoning |
| T5 | Menampilkan rekomendasi posisi alternatif | Kandidat yang tidak sesuai posisi dilamar tetap teridentifikasi untuk posisi lain |

---

## 3. Pengguna dan Peran

| Peran | Deskripsi | Akses Utama |
|-------|-----------|-------------|
| HR Staff | Menjalankan operasional rekrutmen harian | Lihat ranking, input skor tes, lihat rekomendasi |
| HR Admin / Manajer | Mengelola konfigurasi sistem | Kelola knowledge base, atur bobot evaluasi, kelola posisi |

> Catatan: Pelamar **tidak** mengakses dashboard ini. Pelamar menggunakan portal terpisah (Next.js).

---

## 4. Ruang Lingkup

### 4.1. Termasuk dalam Lingkup (In Scope)
- Manajemen knowledge base rekrutmen (CRUD konten yang kemudian diindeks ke Qdrant melalui Django API)
- Manajemen posisi/lowongan dan konfigurasi bobot evaluasi per posisi
- Dashboard Ranking Awal (Tahap 1) - read-only dari hasil sistem
- Input skor asesmen lanjutan (Tahap 2)
- Dashboard Ranking Akhir + Rekomendasi (Tahap 3) - read-only dari hasil sistem
- Penyajian AI reasoning dan rekomendasi posisi alternatif
- Manajemen autentikasi dan peran pengguna HR

### 4.2. Di Luar Lingkup (Out of Scope)
- Eksekusi resume parsing, evaluasi LLM, retrieval RAG, dan embedding → ditangani **Django API**
- Penyimpanan vektor → ditangani **Qdrant Cloud** (via Django)
- Pengisian data lamaran oleh kandidat → ditangani **portal Next.js**
- Pengambilan keputusan otomatis tanpa persetujuan HR

---

## 5. Konteks Integrasi

```
[ HR Dashboard (Laravel) ]
        │  REST API
        ▼
[ Django API ] ── LLM (Sumopod) ── RAG ── Qdrant Cloud (vektor knowledge base)
        │
        ▼
[ PostgreSQL ] (data kandidat, skor tes, hasil evaluasi, transaksional)
```

**Catatan arsitektur penting:**
- Hanya dokumen knowledge base (job description, kompetensi, persyaratan, kriteria, bobot) yang divektorkan dan disimpan di Qdrant. **CV kandidat TIDAK divektorkan.**
- HR Dashboard membaca/menulis data relasional ke PostgreSQL, dan memicu proses AI melalui pemanggilan Django API.
- Embedding (nomic-embed-text via Ollama) dijalankan pada sisi pemrosesan AI, bukan oleh dashboard.

---

## 6. Kebutuhan Fungsional

### 6.1. Modul Manajemen Knowledge Base Rekrutmen
**Tujuan:** HR dapat mengelola seluruh konten yang menjadi dasar evaluasi sistem.

| ID | User Story | Prioritas |
|----|------------|-----------|
| KB-1 | Sebagai HR Admin, saya dapat menambah/mengubah/menghapus **deskripsi jabatan** per posisi | Must |
| KB-2 | Sebagai HR Admin, saya dapat mengelola **standar kompetensi jabatan** (hard & soft skill) | Must |
| KB-3 | Sebagai HR Admin, saya dapat mengelola **persyaratan minimum** (pendidikan, pengalaman) | Must |
| KB-4 | Sebagai HR Admin, saya dapat mengelola **kriteria penilaian** per posisi | Must |
| KB-5 | Saat konten disimpan, dashboard memicu Django API untuk re-indexing ke Qdrant | Must |
| KB-6 | Sebagai HR Admin, saya dapat melihat status indexing (berhasil/gagal/proses) | Should |

### 6.2. Modul Manajemen Posisi dan Bobot Evaluasi
| ID | User Story | Prioritas |
|----|------------|-----------|
| POS-1 | Sebagai HR Admin, saya dapat mengelola **daftar posisi** yang sedang dibuka | Must |
| POS-2 | Sebagai HR Admin, saya dapat mengatur **bobot evaluasi** per posisi (mis. CV 40%, psikotes 20%, tes teknis 20%, wawancara 20%) | Must |
| POS-3 | Total bobot divalidasi harus berjumlah 100% sebelum disimpan | Must |
| POS-4 | Perubahan bobot tersimpan ke knowledge base dan dipakai pada Tahap 3 | Must |

### 6.3. Modul Dashboard Ranking Awal (Tahap 1 - Read Only)
**Tujuan:** Menampilkan hasil screening CV yang diproduksi sistem.

| ID | User Story | Prioritas |
|----|------------|-----------|
| RA-1 | Sebagai HR, saya dapat melihat daftar kandidat per posisi dengan **CV Match Score** dan peringkat awal | Must |
| RA-2 | Sebagai HR, saya dapat membuka detail kandidat untuk melihat **AI reasoning** atas skornya | Must |
| RA-3 | Sebagai HR, saya dapat melihat **rekomendasi posisi alternatif** bila profil kandidat lebih sesuai untuk posisi lain | Must |
| RA-4 | Sebagai HR, saya dapat menandai kandidat sebagai **lolos ke tahap asesmen** | Must |
| RA-5 | Sebagai HR, saya dapat memfilter/mengurutkan kandidat (skor, posisi, status) | Should |

### 6.4. Modul Input Skor Asesmen (Tahap 2)
**Tujuan:** HR menginput skor hasil tes ke sistem.

| ID | User Story | Prioritas |
|----|------------|-----------|
| AS-1 | Sebagai HR, saya dapat menginput **skor psikotes** per kandidat | Must |
| AS-2 | Sebagai HR, saya dapat menginput **skor tes teknis** per kandidat | Must |
| AS-3 | Sebagai HR, saya dapat menginput **skor wawancara** (opsional) | Should |
| AS-4 | Input skor divalidasi terhadap rentang nilai yang ditetapkan | Must |
| AS-5 | Skor tersimpan ke PostgreSQL dan menjadi masukan Tahap 3 | Must |

### 6.5. Modul Dashboard Ranking Akhir dan Rekomendasi (Tahap 3 - Read Only)
**Tujuan:** Menyajikan hasil re-ranking final sebagai bahan keputusan.

| ID | User Story | Prioritas |
|----|------------|-----------|
| RK-1 | Sebagai HR, saya dapat memicu proses **AI scoring & final ranking** setelah skor asesmen lengkap | Must |
| RK-2 | Sebagai HR, saya dapat melihat **skor akhir** dan **peringkat akhir** kandidat | Must |
| RK-3 | Sebagai HR, saya dapat melihat kategori rekomendasi: **Highly Recommended / Recommended / Not Recommended** | Must |
| RK-4 | Sebagai HR, saya dapat membaca **reasoning final** yang transparan dalam bahasa alami | Must |
| RK-5 | Sebagai HR, saya dapat mengekspor rekap (mis. PDF/Excel) untuk keperluan dokumentasi | Could |

### 6.6. Modul Rekap dan Insight
| ID | User Story | Prioritas |
|----|------------|-----------|
| IN-1 | Sebagai HR, saya dapat melihat **rekap hasil tes** seluruh kandidat dalam satu tampilan | Should |
| IN-2 | Sebagai HR, saya dapat melihat ringkasan AI Insight per posisi | Could |

### 6.7. Modul Autentikasi dan Manajemen Pengguna
| ID | User Story | Prioritas |
|----|------------|-----------|
| AU-1 | Pengguna harus login sebelum mengakses dashboard | Must |
| AU-2 | Hak akses dibedakan antara HR Staff dan HR Admin | Must |
| AU-3 | Aktivitas sensitif (ubah bobot, hapus KB) tercatat dalam log | Should |

---

## 7. Kebutuhan Non-Fungsional

| Kategori | Kebutuhan |
|----------|-----------|
| Keamanan | Autentikasi wajib; otorisasi berbasis peran; pencatatan aktivitas sensitif |
| Privasi Data | Pemrosesan data CV dan kandidat mengikuti UU No. 27 Tahun 2022 (PDP); akses dibatasi sesuai peran |
| Keandalan | Dashboard tetap menampilkan data terakhir jika Django API tidak responsif; status proses AI ditampilkan jelas |
| Usability | Alur tiga tahap terlihat jelas; reasoning mudah dibaca non-teknis |
| Kompatibilitas | Akses melalui browser desktop modern |
| Auditabilitas | Setiap skor dan keputusan dapat ditelusuri sumbernya (input HR vs hasil AI) |

---

## 8. Alur Pengguna Utama (HR)


1. **Konfigurasi awal** - HR Admin mengisi knowledge base dan bobot evaluasi per posisi → sistem mengindeks ke Qdrant via Django API.
2. **Screening (Tahap 1)** - HR membuka Dashboard Ranking Awal, meninjau skor + reasoning, melihat rekomendasi posisi alternatif, dan menandai kandidat yang lolos.
3. **Asesmen (Tahap 2)** - Kandidat mengikuti psikotes & tes teknis. HR menginput skor melalui dashboard.
4. **Re-ranking (Tahap 3)** - HR memicu AI scoring final, lalu meninjau ranking akhir, kategori rekomendasi, dan reasoning.
5. **Keputusan** - HR menggunakan output sebagai bahan pertimbangan untuk keputusan akhir.

---

## 9. Asumsi dan Ketergantungan

- Django API menyediakan endpoint untuk: indexing knowledge base, screening CV, evaluasi/ranking, dan re-ranking final.
- Skema PostgreSQL untuk kandidat, skor, dan hasil evaluasi telah tersedia dan diakses bersama oleh dashboard dan Django API.
- Knowledge base dan data CV PT Cita Rasa Mendunia tersedia berdasarkan izin resmi manajemen.
- Mekanisme auto-fallback LLM (Gemini 2.5 Flash → MiniMax) ditangani pada sisi Django, transparan bagi dashboard.

---

## 10. Pertanyaan Terbuka

- Mekanisme bobot evaluasi pada Tahap 3: formula pembobotan murni, atau dengan threshold minimum per komponen? (Keputusan ini memengaruhi tampilan/validasi pada modul POS-2 dan RK-1.)
- Format ekspor rekap final yang dibutuhkan HR (PDF, Excel, atau keduanya).




# Desain Database PostgreSQL - Sistem Otomasi Rekrutmen Berbasis LLM & RAG

> Database: PostgreSQL
> Backend: Django
> Status threshold mechanism: **Option B** (threshold minimum per komponen, dengan default global yang bisa di-override per posisi)
> Skala skor: 0–100 (decimal, 2 angka desimal)

---

## Daftar Tabel

1. `system_settings`
2. `posisi`
3. `bobot_evaluasi`
4. `kandidat`
5. `kandidat_lamaran`
6. `profil_cv`
7. `hasil_screening_awal`
8. `hasil_asesmen`
9. `hasil_akhir`
10. `posisi_alternatif`
11. `user_hr`

---

## 1. `system_settings`

Tabel single-row (hanya 1 baris di seluruh sistem). Menyimpan nilai default bobot dan threshold yang dipakai sebagai fallback ketika `bobot_evaluasi` untuk suatu posisi belum diisi/di-override.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `default_threshold_cv` | DECIMAL(5,2) | NOT NULL, DEFAULT 0 | Skala 0–100 |
| `default_threshold_psikotes` | DECIMAL(5,2) | NOT NULL | Skala 0–100 |
| `default_threshold_teknis` | DECIMAL(5,2) | NOT NULL | Skala 0–100 |
| `default_bobot_cv` | DECIMAL(5,2) | NOT NULL | Persentase (total semua bobot = 100) |
| `default_bobot_psikotes` | DECIMAL(5,2) | NOT NULL | |
| `default_bobot_teknis` | DECIMAL(5,2) | NOT NULL | |
| `default_bobot_wawancara` | DECIMAL(5,2) | NOT NULL | |
| `updated_at` | TIMESTAMP | NOT NULL | |

**Catatan implementasi:** validasi di level aplikasi (Django) - pastikan `default_bobot_cv + default_bobot_psikotes + default_bobot_teknis + default_bobot_wawancara = 100`.

---

## 2. `posisi`

Master data posisi/jabatan yang dibuka. Sering berubah (banyak posisi, sering buka/tutup lowongan).

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `nama_posisi` | VARCHAR(150) | NOT NULL | |
| `departemen` | VARCHAR(100) | NOT NULL | |
| `deskripsi_pekerjaan` | TEXT | NOT NULL | Sumber dokumen yang juga divektorisasi ke Qdrant |
| `persyaratan_minimum` | TEXT | NULLABLE | |
| `status_aktif` | BOOLEAN | NOT NULL, DEFAULT true | Untuk nonaktifkan posisi tanpa hapus data historis |
| `created_at` | TIMESTAMP | NOT NULL | |

**Index:** `status_aktif`, `departemen`

---

## 3. `bobot_evaluasi`

Konfigurasi bobot dan threshold per posisi. Relasi 1-to-1 (logis) dengan `posisi`. Semua kolom bobot/threshold **nullable** - kalau NULL, sistem fallback ke `system_settings`.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `posisi_id` | UUID | FK → `posisi.id`, UNIQUE, NOT NULL | |
| `bobot_cv` | DECIMAL(5,2) | NULLABLE | Fallback: `system_settings.default_bobot_cv` |
| `bobot_psikotes` | DECIMAL(5,2) | NULLABLE | Fallback ke default |
| `bobot_teknis` | DECIMAL(5,2) | NULLABLE | Fallback ke default |
| `bobot_wawancara` | DECIMAL(5,2) | NULLABLE | Fallback ke default |
| `threshold_min_cv` | DECIMAL(5,2) | NULLABLE | Fallback ke default |
| `threshold_min_psikotes` | DECIMAL(5,2) | NULLABLE | Fallback ke default |
| `threshold_min_teknis` | DECIMAL(5,2) | NULLABLE | Fallback ke default |
| `qdrant_point_id` | VARCHAR(100) | NULLABLE | Referensi ke point/document yang sama di Qdrant collection bobot evaluasi |
| `updated_at` | TIMESTAMP | NOT NULL | |

**Logika resolusi nilai (di level aplikasi, bukan di DB):**
```python
def get_threshold_psikotes(posisi_id):
    bobot = BobotEvaluasi.objects.get(posisi_id=posisi_id)
    return bobot.threshold_min_psikotes or SystemSettings.objects.first().default_threshold_psikotes
```
Pola yang sama dipakai untuk semua kolom bobot dan threshold lainnya.

---

## 4. `kandidat`

Data diri kandidat. Dipisah dari `kandidat_lamaran` karena satu kandidat bisa melamar ke beberapa posisi pada waktu berbeda.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `nama_lengkap` | VARCHAR(150) | NOT NULL | |
| `email` | VARCHAR(150) | NOT NULL, UNIQUE | |
| `no_telepon` | VARCHAR(30) | NULLABLE | |
| `link_sosial_media` | TEXT | NULLABLE | Bisa simpan JSON array kalau lebih dari satu link |
| `created_at` | TIMESTAMP | NOT NULL | |

**Catatan:** sesuai UU No. 27 Tahun 2022 (PDP) - pastikan ada mekanisme retensi/penghapusan data kandidat sesuai izin yang diberikan PT Cita Rasa Mendunia.

---

## 5. `kandidat_lamaran`

Satu baris = satu lamaran kandidat untuk satu posisi. Tabel sentral yang jadi referensi hampir semua tabel hasil evaluasi.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `kandidat_id` | UUID | FK → `kandidat.id`, NOT NULL | |
| `posisi_id` | UUID | FK → `posisi.id`, NOT NULL | |
| `file_cv_path` | VARCHAR(255) | NOT NULL | Path/URL file CV (PDF/DOCX) |
| `status_tahap` | VARCHAR(30) | NOT NULL, DEFAULT 'screening' | Enum aplikasi: `screening`, `tes`, `scoring_akhir`, `selesai`, `ditolak` |
| `tanggal_melamar` | TIMESTAMP | NOT NULL | |

**Index:** `kandidat_id`, `posisi_id`, `status_tahap`

---

## 6. `profil_cv`

Hasil dari modul LLM CV Refinement (Tahap 1). Relasi 1-to-1 dengan `kandidat_lamaran`.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `lamaran_id` | UUID | FK → `kandidat_lamaran.id`, UNIQUE, NOT NULL | |
| `data_terstruktur` | JSONB | NOT NULL | Output JSON lengkap dari LLM refinement, jadi query untuk RAG retrieval |
| `riwayat_pendidikan` | TEXT | NULLABLE | |
| `riwayat_pekerjaan` | TEXT | NULLABLE | |
| `keterampilan` | TEXT | NULLABLE | |
| `diproses_at` | TIMESTAMP | NOT NULL | |

---

## 7. `hasil_screening_awal`

Output Tahap 1 (screening CV & ranking awal). Relasi 1-to-1 dengan `kandidat_lamaran`.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `lamaran_id` | UUID | FK → `kandidat_lamaran.id`, UNIQUE, NOT NULL | |
| `cv_match_score` | DECIMAL(5,2) | NOT NULL | Skala 0–100 |
| `ranking_awal` | INTEGER | NULLABLE | Diisi setelah seluruh kandidat di posisi tersebut dievaluasi |
| `ai_reasoning` | TEXT | NOT NULL | Penjelasan LLM mengenai faktor penilaian |
| `konteks_retrieval` | JSONB | NOT NULL | Dokumen apa saja yang diambil dari Qdrant saat evaluasi - penting untuk uji konsistensi RAG (faithfulness) |
| `dievaluasi_at` | TIMESTAMP | NOT NULL | |

**Index:** `lamaran_id`, `ranking_awal`

---

## 8. `hasil_asesmen`

Output Tahap 2 (psikotes & tes teknis). Satu-satunya tabel yang diisi manual oleh HR, bukan AI.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `lamaran_id` | UUID | FK → `kandidat_lamaran.id`, UNIQUE, NOT NULL | |
| `input_by_hr_id` | UUID | FK → `user_hr.id`, NOT NULL | |
| `skor_psikotes` | DECIMAL(5,2) | NULLABLE | Skala 0–100. Nullable karena bisa diisi bertahap |
| `skor_tes_teknis` | DECIMAL(5,2) | NULLABLE | Skala 0–100 |
| `skor_wawancara` | DECIMAL(5,2) | NULLABLE | Opsional sesuai proposal |
| `catatan_hr` | TEXT | NULLABLE | |
| `tanggal_tes` | TIMESTAMP | NOT NULL | |

---

## 9. `hasil_akhir`

Output Tahap 3 (AI scoring & re-ranking final). Tabel paling kompleks karena harus menampung: (a) hasil otomatis dari logika threshold + weighted scoring, dan (b) kemungkinan override manual oleh HR.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `lamaran_id` | UUID | FK → `kandidat_lamaran.id`, UNIQUE, NOT NULL | |
| `skor_akhir` | DECIMAL(5,2) | NOT NULL | Skala 0–100, hasil weighted scoring |
| `ranking_akhir` | INTEGER | NULLABLE | |
| `kategori_sistem` | VARCHAR(30) | NOT NULL | Hasil mentah AI: `highly_recommended`, `recommended`, `not_recommended`. **Tidak pernah diubah** setelah disimpan - untuk audit |
| `kategori_final` | VARCHAR(30) | NOT NULL | Nilai yang ditampilkan ke HR. Default = `kategori_sistem`, bisa berubah jika di-override |
| `is_threshold_gagal` | BOOLEAN | NOT NULL, DEFAULT false | True jika minimal satu komponen di bawah threshold |
| `detail_komponen_gagal` | JSONB | NULLABLE | Contoh: `{"psikotes": {"skor": 30, "threshold": 50}}` |
| `ai_reasoning_final` | TEXT | NOT NULL | Penjelasan LLM dalam bahasa alami |
| `detail_skor_komponen` | JSONB | NOT NULL | Breakdown skor × bobot per komponen untuk traceability |
| `is_overridden` | BOOLEAN | NOT NULL, DEFAULT false | |
| `overridden_by_hr_id` | UUID | FK → `user_hr.id`, NULLABLE | |
| `alasan_override` | TEXT | NULLABLE | Wajib diisi di level aplikasi jika `is_overridden = true` |
| `dievaluasi_at` | TIMESTAMP | NOT NULL | |
| `overridden_at` | TIMESTAMP | NULLABLE | |

**Logika penetapan kategori (di level aplikasi, dieksekusi sebelum LLM final scoring atau sebagai post-check):**
```python
def tentukan_kategori_sistem(skor_komponen: dict, threshold: dict, skor_akhir: float) -> tuple[str, bool, dict]:
    gagal = {}
    for komponen, skor in skor_komponen.items():
        batas_min = threshold.get(komponen)
        if batas_min is not None and skor < batas_min:
            gagal[komponen] = {"skor": skor, "threshold": batas_min}

    if gagal:
        return "not_recommended", True, gagal

    if skor_akhir >= 80:
        kategori = "highly_recommended"
    elif skor_akhir >= 60:
        kategori = "recommended"
    else:
        kategori = "not_recommended"

    return kategori, False, {}
```
> Catatan: nilai ambang skor_akhir (80/60) di atas hanya contoh - sesuaikan dengan hasil diskusi/expert validation, dan idealnya juga dikonfigurasi di `system_settings` atau `bobot_evaluasi`, bukan hardcoded.

**Index:** `lamaran_id`, `kategori_final`, `ranking_akhir`

---

## 10. `posisi_alternatif`

Rekomendasi posisi alternatif untuk kandidat yang tidak sesuai dengan posisi yang dilamar.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `lamaran_id` | UUID | FK → `kandidat_lamaran.id`, NOT NULL | |
| `posisi_id` | UUID | FK → `posisi.id`, NOT NULL | Posisi alternatif yang direkomendasikan |
| `skor_kemiripan` | DECIMAL(5,2) | NOT NULL | Skor kemiripan semantik profil kandidat dengan posisi ini |
| `alasan_rekomendasi` | TEXT | NOT NULL | |

**Index:** `lamaran_id`

> Catatan revisi pasca-sidang: secara konseptual proposal menempatkan fitur ini di Tahap 3, tapi seharusnya logikanya dieksekusi di Tahap 1 (saat profil kandidat baru pertama kali dievaluasi terhadap seluruh posisi yang tersedia). Struktur tabel ini sudah independen dari `hasil_akhir` sehingga tidak perlu diubah saat logika dipindah ke Tahap 1 - cukup ubah titik pemanggilannya di kode aplikasi.

---

## 11. `user_hr`

Akun staf HR pengguna dashboard Laravel.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | UUID | PK | |
| `nama` | VARCHAR(150) | NOT NULL | |
| `email` | VARCHAR(150) | NOT NULL, UNIQUE | |
| `role` | VARCHAR(30) | NOT NULL | Enum aplikasi: `admin`, `staff_hr` |
| `created_at` | TIMESTAMP | NOT NULL | |

---

## Diagram Relasi (ringkas)

```
posisi ──┬──< kandidat_lamaran >── kandidat
         ├──── bobot_evaluasi (1:1, nullable override)
         └──< posisi_alternatif

system_settings ── (fallback default) ──> bobot_evaluasi

kandidat_lamaran ──┬──── profil_cv (1:1)
                    ├──── hasil_screening_awal (1:1)
                    ├──── hasil_asesmen (1:1)
                    ├──── hasil_akhir (1:1)
                    └──< posisi_alternatif

user_hr ──< hasil_asesmen (input_by_hr_id)
user_hr ──< hasil_akhir (overridden_by_hr_id)
```

---

## Keputusan Desain yang Masih Terbuka

1. **Apakah review HR untuk kandidat yang gagal threshold itu wajib atau opsional?**
   - Jika **wajib**: butuh state tambahan di `status_tahap` (misal `menunggu_review_hr`) sebelum `kategori_final` dianggap final.
   - Jika **opsional**: `kategori_final` langsung sama dengan `kategori_sistem` secara default, HR override kapan saja sebelum proses rekrutmen ditutup.

2. **Audit trail status_tahap** - apakah perlu tabel `status_log` terpisah untuk mencatat histori perubahan status kandidat (siapa, kapan, dari status apa ke apa)? Relevan untuk kebutuhan compliance UU PDP.

3. **Validasi total bobot = 100%** - perlu diterapkan di level aplikasi (Django model `clean()` / serializer validation), bukan di level database, karena melibatkan kombinasi 4 kolom yang bisa nullable.
