# DB-Backed GET Controllers Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace all `SampleData` static calls with real DB queries via 8 invokable controllers, leaving views unchanged.

**Architecture:** One invokable controller per page. A shared `MapsCandidate` trait transforms `Application` Eloquent models into the same array shape views already expect. Routes switch from closures to controller references.

**Tech Stack:** Laravel 12, Eloquent ORM, SQLite (local dev + test `:memory:`), PHPUnit feature tests.

## Global Constraints

- Views (`resources/views/pages/`) must not be modified — array shape must match SampleData exactly.
- All controllers are invokable (`__invoke()`), no resource routes.
- Tests use `RefreshDatabase` + `DatabaseSeeder` for data.
- Run `composer test` (not `phpunit` directly) — it clears config cache first.
- SQLite in-memory for tests; configured in `phpunit.xml`.
- No auth middleware added in this scope.

---

## File Map

**Create:**
- `app/Http/Controllers/Concerns/MapsCandidate.php` — trait with `mapCandidate()` and `mapPosition()`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/RankingAwalController.php`
- `app/Http/Controllers/AsesmenController.php`
- `app/Http/Controllers/RankingAkhirController.php`
- `app/Http/Controllers/RekapController.php`
- `app/Http/Controllers/KnowledgeBaseController.php`
- `app/Http/Controllers/PosisiController.php`
- `app/Http/Controllers/PenggunaController.php`
- `tests/Feature/DashboardControllerTest.php`
- `tests/Feature/RankingAwalControllerTest.php`
- `tests/Feature/AsesmenControllerTest.php`
- `tests/Feature/RankingAkhirControllerTest.php`
- `tests/Feature/RekapControllerTest.php`
- `tests/Feature/KnowledgeBaseControllerTest.php`
- `tests/Feature/PosisiControllerTest.php`
- `tests/Feature/PenggunaControllerTest.php`

**Modify:**
- `routes/web.php` — swap closures for controller references (Task 10)

---

## Task 1: Run Migrations and Seed Database

**Files:** none created/modified — shell only.

- [ ] **Step 1: Run custom migrations**

```bash
php artisan migrate
```

Expected output includes lines like:
```
  INFO  Running migrations.
  2026_06_21_000001 ✓ create_system_settings_table
  2026_06_21_000002 ✓ create_user_hr_table
  2026_06_21_000003 ✓ create_posisi_table
  ...
  2026_06_21_000012 ✓ add_extra_columns_to_positions_table
```

- [ ] **Step 2: Seed all data**

```bash
php artisan db:seed
```

Expected output:
```
  INFO  Seeding database.
  Database\Seeders\SystemSettingsSeeder ..... DONE
  Database\Seeders\HrUserSeeder ............. DONE
  Database\Seeders\PositionSeeder ........... DONE
  Database\Seeders\CandidateSeeder .......... DONE
```

- [ ] **Step 3: Verify record counts**

```bash
php artisan tinker --execute="
echo 'positions: ' . App\Models\Position::count() . PHP_EOL;
echo 'candidates: ' . App\Models\Candidate::count() . PHP_EOL;
echo 'applications: ' . App\Models\Application::count() . PHP_EOL;
echo 'final_results: ' . App\Models\FinalResult::count() . PHP_EOL;
echo 'hr_users: ' . App\Models\HrUser::count() . PHP_EOL;
"
```

Expected: positions: 3, candidates: 15, applications: 15, final_results: 15, hr_users: 3.

---

## Task 2: MapsCandidate Trait

Shared transformation logic for `Application → array` and `Position → array`.

**Files:**
- Create: `app/Http/Controllers/Concerns/MapsCandidate.php`
- Test: `tests/Feature/MapsCandidate` (tested indirectly via controller tests)

**Interfaces:**
- Produces: `mapCandidate(Application $app): array`, `mapPosition(Position $pos): array`

- [ ] **Step 1: Create the trait**

Create `app/Http/Controllers/Concerns/MapsCandidate.php`:

```php
<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Application;
use App\Models\Position;

trait MapsCandidate
{
    private function mapCandidate(Application $app): array
    {
        $cvProfile  = $app->cvProfile;
        $screening  = $app->initialScreeningResult;
        $assessment = $app->assessmentResult;
        $final      = $app->finalResult;
        $altPos     = $app->alternativePositions->first();

        $words    = explode(' ', $app->candidate->full_name);
        $initials = strtoupper(
            substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : '')
        );

        $cvScore  = (float) ($screening?->cv_match_score ?? 0);
        $category = match (true) {
            $cvScore >= 80 => 'Highly Recommended',
            $cvScore >= 60 => 'Recommended',
            default        => 'Not Recommended',
        };

        $stageMap = [
            'completed'     => 'Lolos ke asesmen',
            'final_scoring' => 'Lolos ke asesmen',
            'assessment'    => 'Lolos ke asesmen',
            'screening'     => 'Menunggu asesmen',
            'rejected'      => 'Tidak lolos',
        ];

        $finalCategoryMap = [
            'highly_recommended' => 'Highly Recommended',
            'recommended'        => 'Recommended',
            'not_recommended'    => 'Not Recommended',
        ];

        $structuredData = $cvProfile?->structured_data ?? [];

        return [
            'id'             => $app->id,
            'positionKey'    => $app->position->slug,
            'name'           => $app->candidate->full_name,
            'initials'       => $initials,
            'position'       => $app->position->name,
            'experience'     => $cvProfile?->work_history ?? '',
            'location'       => $structuredData['location'] ?? '',
            'education'      => $cvProfile?->education_history ?? '',
            'cvScore'        => (int) $cvScore,
            'rank'           => $screening?->initial_rank,
            'category'       => $category,
            'reasoning'      => $screening?->ai_reasoning ?? '',
            'tags'           => $cvProfile?->skills ? explode(', ', $cvProfile->skills) : [],
            'stage'          => $stageMap[$app->stage_status] ?? 'Menunggu asesmen',
            'assessment'     => [
                'psikotes'   => $assessment ? (int) $assessment->psychotest_score : null,
                'teknis'     => $assessment ? (int) $assessment->technical_score : null,
                'wawancara'  => $assessment ? (int) $assessment->interview_score : null,
            ],
            'finalScore'     => $final ? (int) $final->final_score : null,
            'finalRank'      => $final?->final_rank,
            'finalCategory'  => $final ? ($finalCategoryMap[$final->final_category] ?? null) : null,
            'finalReasoning' => $final?->ai_final_reasoning,
            'altPosition'    => $altPos?->position?->name,
            'altScore'       => $altPos ? (int) $altPos->similarity_score : null,
        ];
    }

    private function mapPosition(Position $pos): array
    {
        $weight = $pos->evaluationWeight;

        return [
            'key'            => $pos->slug,
            'title'          => $pos->name,
            'department'     => $pos->department,
            'applicants'     => $pos->applications->count(),
            'status'         => $pos->is_active ? 'Dibuka' : 'Ditutup',
            'weights'        => [
                'CV / Screening' => (int) ($weight?->cv_weight ?? 0),
                'Psikotes'       => (int) ($weight?->psychotest_weight ?? 0),
                'Tes Teknis'     => (int) ($weight?->technical_weight ?? 0),
                'Wawancara'      => (int) ($weight?->interview_weight ?? 0),
            ],
            'skills'         => $pos->skills ?? [],
            'requirements'   => $pos->minimum_requirements
                ? explode("\n", $pos->minimum_requirements)
                : [],
            'jobDescription' => $pos->job_description
                ? explode("\n", $pos->job_description)
                : [],
        ];
    }

    private function loadApplications(array $withs = [], array $wheres = [])
    {
        $query = \App\Models\Application::with(array_merge([
            'candidate',
            'position',
            'cvProfile',
            'initialScreeningResult',
            'assessmentResult',
            'finalResult',
            'alternativePositions.position',
        ], $withs));

        foreach ($wheres as $where) {
            $query = $where($query);
        }

        return $query->get();
    }

    private function loadPositions(): array
    {
        return \App\Models\Position::with(['evaluationWeight', 'applications'])->get()
            ->map(fn ($pos) => $this->mapPosition($pos))
            ->values()
            ->all();
    }
}
```

- [ ] **Step 2: Commit**

```bash
git add app/Http/Controllers/Concerns/MapsCandidate.php
git commit -m "feat: add MapsCandidate trait for DB→array transformation"
```

---

## Task 3: DashboardController

**Files:**
- Create: `app/Http/Controllers/DashboardController.php`
- Create: `tests/Feature/DashboardControllerTest.php`

**Interfaces:**
- Consumes: `MapsCandidate::mapCandidate()`, `MapsCandidate::mapPosition()`, `MapsCandidate::loadPositions()`
- Produces: view `pages.dashboard` with `candidates` (array, max 6), `positions` (array), `knowledgeBase` (array)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/DashboardControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dashboard_returns_200(): void
    {
        $this->get(route('page.dashboard'))->assertOk();
    }

    public function test_dashboard_passes_correct_view_keys(): void
    {
        $response = $this->get(route('page.dashboard'));
        $response->assertViewHasAll(['candidates', 'positions', 'knowledgeBase']);
    }

    public function test_dashboard_candidates_have_required_keys(): void
    {
        $response   = $this->get(route('page.dashboard'));
        $candidates = $response->viewData('candidates');
        $this->assertNotEmpty($candidates);
        $this->assertArrayHasKey('positionKey', $candidates[0]);
        $this->assertArrayHasKey('cvScore', $candidates[0]);
        $this->assertArrayHasKey('category', $candidates[0]);
        $this->assertArrayHasKey('assessment', $candidates[0]);
    }

    public function test_dashboard_candidates_limited_to_6(): void
    {
        $response   = $this->get(route('page.dashboard'));
        $candidates = $response->viewData('candidates');
        $this->assertLessThanOrEqual(6, count($candidates));
    }

    public function test_dashboard_positions_have_required_keys(): void
    {
        $response  = $this->get(route('page.dashboard'));
        $positions = $response->viewData('positions');
        $this->assertNotEmpty($positions);
        $this->assertArrayHasKey('key', $positions[0]);
        $this->assertArrayHasKey('weights', $positions[0]);
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter DashboardControllerTest
```

Expected: FAIL — `DashboardController` not found or route returns closure result.

- [ ] **Step 3: Create DashboardController**

Create `app/Http/Controllers/DashboardController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\FinalResult;
use App\Models\Position;
use App\Support\SampleData;

class DashboardController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $recentApplications = Application::with([
            'candidate', 'position', 'cvProfile',
            'initialScreeningResult', 'assessmentResult',
            'finalResult', 'alternativePositions.position',
        ])
        ->orderBy('applied_at', 'desc')
        ->limit(6)
        ->get();

        $candidates = $recentApplications
            ->map(fn ($app) => $this->mapCandidate($app))
            ->values()
            ->all();

        $positions = $this->loadPositions();

        return view('pages.dashboard', [
            'candidates'    => $candidates,
            'positions'     => $positions,
            'knowledgeBase' => SampleData::knowledgeBase(),
        ]);
    }
}
```

- [ ] **Step 4: Update route for dashboard**

In `routes/web.php`, replace the `/dashboard` closure:

```php
// Add at top with other use statements:
use App\Http\Controllers\DashboardController;

// Replace:
Route::get('/dashboard', fn () => view('pages.dashboard', [
    'candidates' => SampleData::candidates(),
    'positions' => SampleData::positions(),
    'knowledgeBase' => SampleData::knowledgeBase(),
]))->name('page.dashboard');

// With:
Route::get('/dashboard', DashboardController::class)->name('page.dashboard');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter DashboardControllerTest
```

Expected: All 5 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/DashboardController.php tests/Feature/DashboardControllerTest.php routes/web.php
git commit -m "feat: add DashboardController with DB queries"
```

---

## Task 4: RankingAwalController

**Files:**
- Create: `app/Http/Controllers/RankingAwalController.php`
- Create: `tests/Feature/RankingAwalControllerTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `MapsCandidate::mapCandidate()`, `MapsCandidate::loadPositions()`
- Produces: view `pages.ranking-awal` with `groupedCandidates` (array keyed by positionKey), `positions` (array)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/RankingAwalControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingAwalControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ranking_awal_returns_200(): void
    {
        $this->get(route('page.ranking-awal'))->assertOk();
    }

    public function test_ranking_awal_passes_correct_view_keys(): void
    {
        $this->get(route('page.ranking-awal'))
            ->assertViewHasAll(['groupedCandidates', 'positions']);
    }

    public function test_ranking_awal_grouped_by_position_key(): void
    {
        $response         = $this->get(route('page.ranking-awal'));
        $groupedCandidates = $response->viewData('groupedCandidates');
        $this->assertArrayHasKey('manager-operasional', $groupedCandidates);
        $this->assertArrayHasKey('crew-store', $groupedCandidates);
        $this->assertArrayHasKey('cook-resto', $groupedCandidates);
    }

    public function test_ranking_awal_each_candidate_has_cv_score(): void
    {
        $response         = $this->get(route('page.ranking-awal'));
        $groupedCandidates = $response->viewData('groupedCandidates');
        $first             = reset($groupedCandidates)[0];
        $this->assertArrayHasKey('cvScore', $first);
        $this->assertArrayHasKey('category', $first);
        $this->assertArrayHasKey('reasoning', $first);
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter RankingAwalControllerTest
```

Expected: FAIL.

- [ ] **Step 3: Create RankingAwalController**

Create `app/Http/Controllers/RankingAwalController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;

class RankingAwalController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $applications = $this->loadApplications();

        $candidates = $applications
            ->map(fn ($app) => $this->mapCandidate($app))
            ->values()
            ->all();

        $groupedCandidates = collect($candidates)
            ->groupBy('positionKey')
            ->toArray();

        $positions = $this->loadPositions();

        return view('pages.ranking-awal', compact('groupedCandidates', 'positions'));
    }
}
```

- [ ] **Step 4: Update route**

In `routes/web.php`, add use and replace closure:

```php
use App\Http\Controllers\RankingAwalController;

// Replace:
Route::get('/ranking-awal', fn () => view('pages.ranking-awal', [
    'groupedCandidates' => SampleData::groupedCandidates(),
    'positions' => SampleData::positions(),
]))->name('page.ranking-awal');

// With:
Route::get('/ranking-awal', RankingAwalController::class)->name('page.ranking-awal');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter RankingAwalControllerTest
```

Expected: All 4 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/RankingAwalController.php tests/Feature/RankingAwalControllerTest.php routes/web.php
git commit -m "feat: add RankingAwalController with DB queries"
```

---

## Task 5: AsesmenController

**Files:**
- Create: `app/Http/Controllers/AsesmenController.php`
- Create: `tests/Feature/AsesmenControllerTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `MapsCandidate::mapCandidate()`, `MapsCandidate::loadApplications()`, `MapsCandidate::loadPositions()`
- Produces: view `pages.asesmen` with `groupedCandidates` (filtered, no `not_recommended` or `rejected`), `positions`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/AsesmenControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesmenControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_asesmen_returns_200(): void
    {
        $this->get(route('page.asesmen'))->assertOk();
    }

    public function test_asesmen_passes_correct_view_keys(): void
    {
        $this->get(route('page.asesmen'))
            ->assertViewHasAll(['groupedCandidates', 'positions']);
    }

    public function test_asesmen_excludes_not_recommended_candidates(): void
    {
        $response          = $this->get(route('page.asesmen'));
        $groupedCandidates = $response->viewData('groupedCandidates');

        foreach ($groupedCandidates as $group) {
            foreach ($group as $candidate) {
                $this->assertNotEquals('Not Recommended', $candidate['finalCategory']);
            }
        }
    }

    public function test_asesmen_excludes_rejected_candidates(): void
    {
        $response          = $this->get(route('page.asesmen'));
        $groupedCandidates = $response->viewData('groupedCandidates');

        foreach ($groupedCandidates as $group) {
            foreach ($group as $candidate) {
                $this->assertNotEquals('Tidak lolos', $candidate['stage']);
            }
        }
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter AsesmenControllerTest
```

Expected: FAIL.

- [ ] **Step 3: Create AsesmenController**

Create `app/Http/Controllers/AsesmenController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;

class AsesmenController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $applications = $this->loadApplications(wheres: [
            fn ($q) => $q->where('stage_status', '!=', 'rejected'),
            fn ($q) => $q->whereDoesntHave('finalResult', fn ($r) => $r->where('final_category', 'not_recommended')),
        ]);

        $candidates = $applications
            ->map(fn ($app) => $this->mapCandidate($app))
            ->values()
            ->all();

        $groupedCandidates = collect($candidates)
            ->groupBy('positionKey')
            ->toArray();

        $positions = $this->loadPositions();

        return view('pages.asesmen', compact('groupedCandidates', 'positions'));
    }
}
```

- [ ] **Step 4: Update route**

```php
use App\Http\Controllers\AsesmenController;

// Replace:
Route::get('/asesmen', fn () => view('pages.asesmen', [
    'groupedCandidates' => SampleData::groupedCandidates(),
    'positions' => SampleData::positions(),
]))->name('page.asesmen');

// With:
Route::get('/asesmen', AsesmenController::class)->name('page.asesmen');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter AsesmenControllerTest
```

Expected: All 4 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/AsesmenController.php tests/Feature/AsesmenControllerTest.php routes/web.php
git commit -m "feat: add AsesmenController filtering not_recommended and rejected"
```

---

## Task 6: RankingAkhirController

**Files:**
- Create: `app/Http/Controllers/RankingAkhirController.php`
- Create: `tests/Feature/RankingAkhirControllerTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `MapsCandidate::mapCandidate()`, `MapsCandidate::loadPositions()`
- Produces: view `pages.ranking-akhir` with `groupedCandidates` (only apps with finalResult, sorted by finalRank), `positions`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/RankingAkhirControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingAkhirControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ranking_akhir_returns_200(): void
    {
        $this->get(route('page.ranking-akhir'))->assertOk();
    }

    public function test_ranking_akhir_passes_correct_view_keys(): void
    {
        $this->get(route('page.ranking-akhir'))
            ->assertViewHasAll(['groupedCandidates', 'positions']);
    }

    public function test_ranking_akhir_all_candidates_have_final_score(): void
    {
        $response          = $this->get(route('page.ranking-akhir'));
        $groupedCandidates = $response->viewData('groupedCandidates');

        foreach ($groupedCandidates as $group) {
            foreach ($group as $candidate) {
                $this->assertNotNull($candidate['finalScore']);
                $this->assertNotNull($candidate['finalCategory']);
            }
        }
    }

    public function test_ranking_akhir_sorted_by_final_rank_per_group(): void
    {
        $response          = $this->get(route('page.ranking-akhir'));
        $groupedCandidates = $response->viewData('groupedCandidates');

        foreach ($groupedCandidates as $group) {
            $ranks = array_column($group, 'finalRank');
            $sorted = $ranks;
            sort($sorted);
            $this->assertEquals($sorted, $ranks);
        }
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter RankingAkhirControllerTest
```

Expected: FAIL.

- [ ] **Step 3: Create RankingAkhirController**

Create `app/Http/Controllers/RankingAkhirController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;

class RankingAkhirController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $applications = $this->loadApplications(wheres: [
            fn ($q) => $q->whereHas('finalResult'),
        ]);

        $candidates = $applications
            ->map(fn ($app) => $this->mapCandidate($app))
            ->values()
            ->all();

        $groupedCandidates = collect($candidates)
            ->groupBy('positionKey')
            ->map(fn ($group) => $group->sortBy('finalRank')->values()->all())
            ->toArray();

        $positions = $this->loadPositions();

        return view('pages.ranking-akhir', compact('groupedCandidates', 'positions'));
    }
}
```

- [ ] **Step 4: Update route**

```php
use App\Http\Controllers\RankingAkhirController;

// Replace:
Route::get('/ranking-akhir', fn () => view('pages.ranking-akhir', [
    'groupedCandidates' => SampleData::groupedCandidates(),
    'positions' => SampleData::positions(),
]))->name('page.ranking-akhir');

// With:
Route::get('/ranking-akhir', RankingAkhirController::class)->name('page.ranking-akhir');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter RankingAkhirControllerTest
```

Expected: All 4 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/RankingAkhirController.php tests/Feature/RankingAkhirControllerTest.php routes/web.php
git commit -m "feat: add RankingAkhirController sorted by finalRank"
```

---

## Task 7: RekapController

**Files:**
- Create: `app/Http/Controllers/RekapController.php`
- Create: `tests/Feature/RekapControllerTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `MapsCandidate::mapCandidate()`, `MapsCandidate::loadApplications()`, `MapsCandidate::loadPositions()`
- Produces: view `pages.rekap` with flat `candidates` (all 15), `positions`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/RekapControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_rekap_returns_200(): void
    {
        $this->get(route('page.rekap'))->assertOk();
    }

    public function test_rekap_passes_correct_view_keys(): void
    {
        $this->get(route('page.rekap'))
            ->assertViewHasAll(['candidates', 'positions']);
    }

    public function test_rekap_returns_all_15_candidates(): void
    {
        $response   = $this->get(route('page.rekap'));
        $candidates = $response->viewData('candidates');
        $this->assertCount(15, $candidates);
    }

    public function test_rekap_candidates_are_flat_array(): void
    {
        $response   = $this->get(route('page.rekap'));
        $candidates = $response->viewData('candidates');
        $this->assertArrayHasKey('name', $candidates[0]);
        $this->assertArrayHasKey('cvScore', $candidates[0]);
        $this->assertArrayHasKey('finalScore', $candidates[0]);
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter RekapControllerTest
```

Expected: FAIL.

- [ ] **Step 3: Create RekapController**

Create `app/Http/Controllers/RekapController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;

class RekapController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $applications = $this->loadApplications();

        $candidates = $applications
            ->map(fn ($app) => $this->mapCandidate($app))
            ->values()
            ->all();

        $positions = $this->loadPositions();

        return view('pages.rekap', compact('candidates', 'positions'));
    }
}
```

- [ ] **Step 4: Update route**

```php
use App\Http\Controllers\RekapController;

// Replace:
Route::get('/rekap', fn () => view('pages.rekap', [
    'candidates' => SampleData::candidates(),
    'positions' => SampleData::positions(),
]))->name('page.rekap');

// With:
Route::get('/rekap', RekapController::class)->name('page.rekap');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter RekapControllerTest
```

Expected: All 4 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/RekapController.php tests/Feature/RekapControllerTest.php routes/web.php
git commit -m "feat: add RekapController returning all 15 candidates"
```

---

## Task 8: KnowledgeBaseController

**Files:**
- Create: `app/Http/Controllers/KnowledgeBaseController.php`
- Create: `tests/Feature/KnowledgeBaseControllerTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `MapsCandidate::loadPositions()`, `SampleData::knowledgeBase()`
- Produces: view `pages.knowledge-base` with `knowledgeBase` (SampleData), `positions` (DB)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/KnowledgeBaseControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeBaseControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_knowledge_base_returns_200(): void
    {
        $this->get(route('page.knowledge-base'))->assertOk();
    }

    public function test_knowledge_base_passes_correct_view_keys(): void
    {
        $this->get(route('page.knowledge-base'))
            ->assertViewHasAll(['knowledgeBase', 'positions']);
    }

    public function test_knowledge_base_entries_have_required_keys(): void
    {
        $response      = $this->get(route('page.knowledge-base'));
        $knowledgeBase = $response->viewData('knowledgeBase');
        $this->assertNotEmpty($knowledgeBase);
        $this->assertArrayHasKey('type', $knowledgeBase[0]);
        $this->assertArrayHasKey('status', $knowledgeBase[0]);
    }

    public function test_knowledge_base_positions_come_from_db(): void
    {
        $response  = $this->get(route('page.knowledge-base'));
        $positions = $response->viewData('positions');
        $this->assertCount(3, $positions);
        $this->assertArrayHasKey('key', $positions[0]);
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter KnowledgeBaseControllerTest
```

Expected: FAIL.

- [ ] **Step 3: Create KnowledgeBaseController**

Create `app/Http/Controllers/KnowledgeBaseController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;
use App\Support\SampleData;

class KnowledgeBaseController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $positions = $this->loadPositions();

        return view('pages.knowledge-base', [
            'knowledgeBase' => SampleData::knowledgeBase(),
            'positions'     => $positions,
        ]);
    }
}
```

- [ ] **Step 4: Update route**

```php
use App\Http\Controllers\KnowledgeBaseController;

// Replace:
Route::get('/knowledge-base', fn () => view('pages.knowledge-base', [
    'knowledgeBase' => SampleData::knowledgeBase(),
    'positions' => SampleData::positions(),
]))->name('page.knowledge-base');

// With:
Route::get('/knowledge-base', KnowledgeBaseController::class)->name('page.knowledge-base');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter KnowledgeBaseControllerTest
```

Expected: All 4 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/KnowledgeBaseController.php tests/Feature/KnowledgeBaseControllerTest.php routes/web.php
git commit -m "feat: add KnowledgeBaseController with positions from DB"
```

---

## Task 9: PosisiController

**Files:**
- Create: `app/Http/Controllers/PosisiController.php`
- Create: `tests/Feature/PosisiControllerTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `MapsCandidate::loadPositions()`
- Produces: view `pages.posisi` with `positions` (array with weights from DB)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PosisiControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosisiControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_posisi_returns_200(): void
    {
        $this->get(route('page.posisi'))->assertOk();
    }

    public function test_posisi_passes_positions_to_view(): void
    {
        $this->get(route('page.posisi'))->assertViewHas('positions');
    }

    public function test_posisi_returns_3_positions(): void
    {
        $response  = $this->get(route('page.posisi'));
        $positions = $response->viewData('positions');
        $this->assertCount(3, $positions);
    }

    public function test_posisi_positions_have_weights(): void
    {
        $response  = $this->get(route('page.posisi'));
        $positions = $response->viewData('positions');
        $weights   = $positions[0]['weights'];
        $this->assertArrayHasKey('CV / Screening', $weights);
        $this->assertArrayHasKey('Psikotes', $weights);
        $this->assertArrayHasKey('Tes Teknis', $weights);
        $this->assertArrayHasKey('Wawancara', $weights);
    }

    public function test_posisi_positions_have_skills_and_requirements(): void
    {
        $response  = $this->get(route('page.posisi'));
        $positions = $response->viewData('positions');
        $this->assertIsArray($positions[0]['skills']);
        $this->assertIsArray($positions[0]['requirements']);
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter PosisiControllerTest
```

Expected: FAIL.

- [ ] **Step 3: Create PosisiController**

Create `app/Http/Controllers/PosisiController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;

class PosisiController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $positions = $this->loadPositions();

        return view('pages.posisi', compact('positions'));
    }
}
```

- [ ] **Step 4: Update route**

```php
use App\Http\Controllers\PosisiController;

// Replace:
Route::get('/posisi', fn () => view('pages.posisi', [
    'positions' => SampleData::positions(),
]))->name('page.posisi');

// With:
Route::get('/posisi', PosisiController::class)->name('page.posisi');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter PosisiControllerTest
```

Expected: All 5 tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/PosisiController.php tests/Feature/PosisiControllerTest.php routes/web.php
git commit -m "feat: add PosisiController with evaluation weights from DB"
```

---

## Task 10: PenggunaController

**Files:**
- Create: `app/Http/Controllers/PenggunaController.php`
- Create: `tests/Feature/PenggunaControllerTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `HrUser::all()`
- Produces: view `pages.pengguna` with `users` array — keys: `name`, `initials`, `email`, `role`, `lastActive`

Role mapping: `'admin' → 'HR Admin'`, `'hr_staff' → 'HR Staff'`.
`lastActive` has no DB column — defaults to `'Baru saja'`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PenggunaControllerTest.php`:

```php
<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenggunaControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pengguna_returns_200(): void
    {
        $this->get(route('page.pengguna'))->assertOk();
    }

    public function test_pengguna_passes_users_to_view(): void
    {
        $this->get(route('page.pengguna'))->assertViewHas('users');
    }

    public function test_pengguna_returns_3_users(): void
    {
        $response = $this->get(route('page.pengguna'));
        $users    = $response->viewData('users');
        $this->assertCount(3, $users);
    }

    public function test_pengguna_users_have_required_keys(): void
    {
        $response = $this->get(route('page.pengguna'));
        $users    = $response->viewData('users');
        $this->assertArrayHasKey('name', $users[0]);
        $this->assertArrayHasKey('initials', $users[0]);
        $this->assertArrayHasKey('email', $users[0]);
        $this->assertArrayHasKey('role', $users[0]);
        $this->assertArrayHasKey('lastActive', $users[0]);
    }

    public function test_pengguna_role_is_human_readable(): void
    {
        $response = $this->get(route('page.pengguna'));
        $users    = $response->viewData('users');
        $roles    = array_column($users, 'role');
        foreach ($roles as $role) {
            $this->assertContains($role, ['HR Admin', 'HR Staff']);
        }
    }
}
```

- [ ] **Step 2: Run test — expect FAIL**

```bash
composer test -- --filter PenggunaControllerTest
```

Expected: FAIL.

- [ ] **Step 3: Create PenggunaController**

Create `app/Http/Controllers/PenggunaController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\HrUser;

class PenggunaController extends Controller
{
    public function __invoke()
    {
        $roleMap = ['admin' => 'HR Admin', 'hr_staff' => 'HR Staff'];

        $users = HrUser::all()->map(function ($user) use ($roleMap) {
            $words    = explode(' ', $user->name);
            $initials = strtoupper(
                substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : '')
            );

            return [
                'name'       => $user->name,
                'initials'   => $initials,
                'email'      => $user->email,
                'role'       => $roleMap[$user->role] ?? $user->role,
                'lastActive' => 'Baru saja',
            ];
        })->values()->all();

        return view('pages.pengguna', compact('users'));
    }
}
```

- [ ] **Step 4: Update route**

```php
use App\Http\Controllers\PenggunaController;

// Replace:
Route::get('/pengguna', fn () => view('pages.pengguna', [
    'users' => SampleData::users(),
]))->name('page.pengguna');

// With:
Route::get('/pengguna', PenggunaController::class)->name('page.pengguna');
```

- [ ] **Step 5: Run test — expect PASS**

```bash
composer test -- --filter PenggunaControllerTest
```

Expected: All 5 tests PASS.

- [ ] **Step 6: Run full test suite**

```bash
composer test
```

Expected: All tests PASS. No SampleData references remain in routes.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/PenggunaController.php tests/Feature/PenggunaControllerTest.php routes/web.php
git commit -m "feat: add PenggunaController; all pages now served from DB"
```
