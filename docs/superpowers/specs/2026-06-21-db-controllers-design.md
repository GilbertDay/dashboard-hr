# Design: DB-Backed Controllers (GET Only)

**Date:** 2026-06-21
**Status:** Approved
**Scope:** Replace SampleData static arrays with DB queries across all 8 pages. Views unchanged.

---

## 1. Architecture

8 invokable controllers in `app/Http/Controllers/`. Routes switch from closures to controller references. Views receive identical array shape as before — no Blade changes needed.

```
routes/web.php
  → [ControllerClass::class]
      → DB queries (Eloquent + eager loading)
      → mapCandidate() transform
      → view($template, $data)
```

### Setup order
1. `php artisan migrate` — runs 12 custom migrations
2. `php artisan db:seed` — SystemSettings → HrUser → Position → Candidate
3. Update `routes/web.php` to use controllers

---

## 2. Controller List

| Controller | Route | Primary DB tables |
|---|---|---|
| `DashboardController` | `/dashboard` | candidates, applications, positions, final_results, system_settings |
| `RankingAwalController` | `/ranking-awal` | applications, initial_screening_results, positions |
| `AsesmenController` | `/asesmen` | applications, assessment_results, positions |
| `RankingAkhirController` | `/ranking-akhir` | applications, final_results, positions |
| `RekapController` | `/rekap` | applications (all scores), positions |
| `KnowledgeBaseController` | `/knowledge-base` | positions (KB stays SampleData — no table) |
| `PosisiController` | `/posisi` | positions, evaluation_weights |
| `PenggunaController` | `/pengguna` | hr_users |

---

## 3. Data Transformation

### 3.1 Eager-load chain (used by 5 controllers)

```php
Application::with([
    'candidate',
    'position',
    'cvProfile',
    'initialScreeningResult',
    'assessmentResult',
    'finalResult',
    'alternativePositions.position',
])->get()
```

### 3.2 Field mapping — `mapCandidate(Application $app): array`

| Output key | Source |
|---|---|
| `id` | `application.id` |
| `positionKey` | `position.slug` |
| `name` | `candidate.full_name` |
| `initials` | first letter of each word in `full_name` (max 2) |
| `position` | `position.name` |
| `experience` | `cvProfile.work_history` |
| `location` | parsed from `cvProfile.structured_data.location` |
| `education` | `cvProfile.education_history` |
| `cvScore` | `initialScreeningResult.cv_match_score` |
| `rank` | `initialScreeningResult.initial_rank` |
| `category` | derived: ≥80 → `Highly Recommended`, ≥60 → `Recommended`, <60 → `Not Recommended` |
| `reasoning` | `initialScreeningResult.ai_reasoning` |
| `tags` | `explode(', ', cvProfile.skills)` |
| `stage` | map `stage_status`: `completed/final_scoring/assessment` → `Lolos ke asesmen`; `screening` → `Menunggu asesmen`; `rejected` → `Tidak lolos` |
| `assessment` | `[psikotes, teknis, wawancara]` from `assessmentResult` (null if no record) |
| `finalScore` | `finalResult.final_score` (null if no record) |
| `finalRank` | `finalResult.final_rank` |
| `finalCategory` | `finalResult.final_category` → title-cased (e.g. `highly_recommended` → `Highly Recommended`) |
| `finalReasoning` | `finalResult.ai_final_reasoning` |
| `altPosition` | `alternativePositions[0].position.name` (null if none) |
| `altScore` | `alternativePositions[0].similarity_score` (null if none) |

`mapCandidate()` is a private method shared across controllers that need it (trait or base controller method).

### 3.3 groupedCandidates

```php
collect($candidates)->groupBy('positionKey')->toArray()
```

---

## 4. Controller-specific Logic

### DashboardController
Stat cards via separate aggregate queries (avoid loading all records for counts):
- Total kandidat: `Candidate::count()`
- Posisi aktif: `Position::where('is_active', true)->count()`
- Menunggu asesmen: `Application::where('stage_status', 'screening')->count()`
- Highly Recommended: `FinalResult::where('final_category', 'highly_recommended')->count()`

Recent 6 candidates: `Application::with([...])->orderBy('applied_at', 'desc')->limit(6)->get()` → `mapCandidate()`

Knowledge base: `SampleData::knowledgeBase()` (no DB table exists)

### RankingAwalController
All applications with screening results, grouped by position. No filter on stage.

### AsesmenController
Exclude `Not Recommended` (final_category = `not_recommended`) and `rejected` stage. Show candidates eligible for assessment input.

Filter: `whereDoesntHave('finalResult', fn($q) => $q->where('final_category', 'not_recommended'))->where('stage_status', '!=', 'rejected')`

### RankingAkhirController
Only applications with `finalResult`. Sorted by `final_rank` ascending per position.

### RekapController
All 15 candidates flat, all score columns populated.

### PosisiController
`Position::with('evaluationWeight')->get()` → map to positions shape. Bobot fields from `evaluation_weights` (cv_weight, psychotest_weight, technical_weight, interview_weight). If no evaluationWeight record → all weights 0.

### PenggunaController
`HrUser::all()` → map to `[name, initials, email, role, lastActive]`. `lastActive` = formatted `last_login_at` or hardcoded "Baru saja" if null.

### KnowledgeBaseController
Positions from DB (`Position::all()`), knowledge base entries from `SampleData::knowledgeBase()`.

---

## 5. Shared Code

Private method `mapCandidate()` extracted to `app/Http/Controllers/Concerns/MapsCandidate.php` trait — used by Dashboard, RankingAwal, Asesmen, RankingAkhir, Rekap controllers.

---

## 6. Out of Scope

- Auth middleware (login page exists but no auth logic yet)
- Write operations (POST/PUT/DELETE routes)
- Knowledge base DB table (no migration exists)
- API integration with Django
