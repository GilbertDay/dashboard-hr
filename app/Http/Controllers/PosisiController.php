<?php

namespace App\Http\Controllers;

use App\Models\EvaluationWeight;
use App\Models\Position;
use App\Support\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PosisiController extends Controller
{
    public function index(Request $request)
    {
        $activeDepartment = $request->get('department', 'all');

        $query = Position::with(['evaluationWeight', 'applications'])->orderBy('created_at');
        if ($activeDepartment !== 'all') {
            $query->where('department', $activeDepartment);
        }

        $positions = $query->get()->map(fn ($pos) => $this->mapPosition($pos))->all();
        $departments = Position::distinct()->orderBy('department')->pluck('department')->all();

        return view('pages.posisi', compact('positions', 'departments', 'activeDepartment'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'               => ['required', 'string', 'max:150'],
            'department'         => ['required', 'string', 'max:100'],
            'job_description'    => ['nullable', 'string'],
            'is_active'          => ['nullable', 'boolean'],
            'cv_weight'               => ['nullable', 'numeric', 'min:0', 'max:100'],
            'psychotest_weight'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'technical_weight'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cv_min_threshold'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            'psychotest_min_threshold' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'technical_min_threshold'  => ['nullable', 'numeric', 'min:0', 'max:100'],
            'skills'                  => ['nullable', 'array'],
            'skills.*'           => ['string', 'max:100'],
            'requirements'       => ['nullable', 'array'],
            'requirements.*'     => ['string', 'max:255'],
        ]);

        $weights = [
            $validated['cv_weight'] ?? null,
            $validated['psychotest_weight'] ?? null,
            $validated['technical_weight'] ?? null,
        ];
        $filledWeights = array_filter($weights, fn ($w) => $w !== null && $w !== '');

        if (count($filledWeights) === 3) {
            $total = array_sum($filledWeights);
            if (abs($total - 100) > 0.01) {
                return back()
                    ->withErrors(['weights' => "Total bobot harus 100%. Saat ini {$total}%."])
                    ->withInput();
            }
        }

        $id = Str::uuid()->toString();
        $slug = Str::slug($validated['name']).'-'.substr($id, 0, 8);

        $skills = array_values(array_filter($validated['skills'] ?? [], fn ($s) => trim($s) !== ''));
        $requirements = array_values(array_filter($validated['requirements'] ?? [], fn ($r) => trim($r) !== ''));

        $position = Position::create([
            'id'                   => $id,
            'slug'                 => $slug,
            'name'                 => $validated['name'],
            'department'           => $validated['department'],
            'job_description'      => $validated['job_description'] ?? '',
            'minimum_requirements' => implode("\n", $requirements),
            'skills'               => $skills ?: null,
            'is_active'            => (bool) ($validated['is_active'] ?? true),
            'created_at'           => now(),
        ]);

        if (count($filledWeights) > 0) {
            EvaluationWeight::create([
                'id'                       => Str::uuid()->toString(),
                'position_id'              => $position->id,
                'cv_weight'                => $validated['cv_weight'] ?: null,
                'psychotest_weight'        => $validated['psychotest_weight'] ?: null,
                'technical_weight'         => $validated['technical_weight'] ?: null,
                'cv_min_threshold'         => $validated['cv_min_threshold'] ?? null,
                'psychotest_min_threshold' => $validated['psychotest_min_threshold'] ?? null,
                'technical_min_threshold'  => $validated['technical_min_threshold'] ?? null,
                'updated_at'               => now(),
            ]);
        }

        LogsActivity::record('posisi', 'create', "Menambah posisi: {$position->name}", 'Position', $position->id);

        return redirect()->route('page.posisi')
            ->with('success', "Posisi \"{$position->name}\" berhasil ditambahkan.");
    }

    public function update(Request $request, string $slug)
    {
        $pos = Position::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:150'],
            'department'      => ['required', 'string', 'max:100'],
            'job_description' => ['nullable', 'string'],
            'is_active'       => ['nullable', 'boolean'],
            'skills'          => ['nullable', 'array'],
            'skills.*'        => ['string', 'max:100'],
            'requirements'    => ['nullable', 'array'],
            'requirements.*'  => ['string', 'max:255'],
        ]);

        $skills = array_values(array_filter($validated['skills'] ?? [], fn ($s) => trim($s) !== ''));
        $requirements = array_values(array_filter($validated['requirements'] ?? [], fn ($r) => trim($r) !== ''));

        $pos->update([
            'name'                 => $validated['name'],
            'department'           => $validated['department'],
            'job_description'      => $validated['job_description'] ?? '',
            'minimum_requirements' => implode("\n", $requirements),
            'skills'               => $skills ?: null,
            'is_active'            => (bool) ($validated['is_active'] ?? false),
        ]);

        LogsActivity::record('posisi', 'update', "Update posisi: {$pos->name}", 'Position', $pos->id);

        return redirect()->route('page.posisi.show', $slug)
            ->with('success', "Posisi \"{$pos->name}\" berhasil diperbarui.");
    }

    public function updateWeights(Request $request, string $slug)
    {
        $pos = Position::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'cv_weight'                => ['required', 'numeric', 'min:0', 'max:100'],
            'psychotest_weight'        => ['required', 'numeric', 'min:0', 'max:100'],
            'technical_weight'         => ['required', 'numeric', 'min:0', 'max:100'],
            'cv_min_threshold'         => ['nullable', 'numeric', 'min:0', 'max:100'],
            'psychotest_min_threshold' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'technical_min_threshold'  => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $total = $validated['cv_weight'] + $validated['psychotest_weight'] + $validated['technical_weight'];
        if (abs($total - 100) > 0.01) {
            return back()
                ->withErrors(['weights' => "Total bobot harus 100%. Saat ini {$total}%."])
                ->withInput();
        }

        $ew = EvaluationWeight::where('position_id', $pos->id)->first();
        $weightData = [
            'cv_weight'                => $validated['cv_weight'],
            'psychotest_weight'        => $validated['psychotest_weight'],
            'technical_weight'         => $validated['technical_weight'],
            'cv_min_threshold'         => $validated['cv_min_threshold'] ?? null,
            'psychotest_min_threshold' => $validated['psychotest_min_threshold'] ?? null,
            'technical_min_threshold'  => $validated['technical_min_threshold'] ?? null,
            'updated_at'               => now(),
        ];

        if ($ew) {
            $ew->update($weightData);
        } else {
            EvaluationWeight::create(array_merge($weightData, [
                'id'          => Str::uuid()->toString(),
                'position_id' => $pos->id,
            ]));
        }

        LogsActivity::record('posisi', 'update', "Update bobot posisi: {$pos->name}", 'Position', $pos->id);

        return redirect()->route('page.posisi.show', $slug)
            ->with('success', 'Bobot evaluasi berhasil diperbarui.');
    }

    public function show(string $slug)
    {
        $pos = Position::with(['evaluationWeight', 'applications'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.posisi-detail', ['pos' => $this->mapPosition($pos)]);
    }

    public function activeJobs()
    {
        $positions = Position::where('is_active', true)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($pos) => [
                'id'                   => $pos->id,
                'slug'                 => $pos->slug,
                'name'                 => $pos->name,
                'department'           => $pos->department,
                'type'                 => $pos->type,
                'salary'               => $pos->salary,
                'benefits'             => $pos->benefits,
                'job_description'      => $pos->job_description,
                'skills'               => $pos->skills ?? [],
                'minimum_requirements' => array_values(
                    array_filter(explode("\n", $pos->minimum_requirements ?? ''), fn ($r) => trim($r) !== '')
                ),
            ]);

        return response()->json([
            'code'    => 200,
            'message' => 'OK',
            'data'    => $positions,
        ]);
    }

    public function jobDetail(string $slug)
    {
        $pos = Position::where('slug', $slug)->where('is_active', true)->first();

        if (! $pos) {
            return response()->json(['code' => 404, 'message' => 'Position not found'], 404);
        }

        return response()->json([
            'code'    => 200,
            'message' => 'OK',
            'data'    => [
                'id'                   => $pos->id,
                'slug'                 => $pos->slug,
                'name'                 => $pos->name,
                'department'           => $pos->department,
                'type'                 => $pos->type,
                'salary'               => $pos->salary,
                'benefits'             => $pos->benefits,
                'job_description'      => $pos->job_description,
                'skills'               => $pos->skills ?? [],
                'minimum_requirements' => array_values(
                    array_filter(explode("\n", $pos->minimum_requirements ?? ''), fn ($r) => trim($r) !== '')
                ),
            ],
        ]);
    }

    private function mapPosition(Position $pos): array
    {
        $ew = $pos->evaluationWeight;
        $requirements = array_values(
            array_filter(explode("\n", $pos->minimum_requirements ?? ''), fn ($r) => trim($r) !== '')
        );

        return [
            'id'              => $pos->id,
            'key'             => $pos->slug,
            'title'           => $pos->name,
            'department'      => $pos->department,
            'job_description' => $pos->job_description,
            'applicants'      => $pos->applications->count(),
            'status'          => $pos->is_active ? 'Dibuka' : 'Ditutup',
            'weights'     => [
                'CV / Screening' => (float) ($ew?->cv_weight ?? 0),
                'Psikotes'       => (float) ($ew?->psychotest_weight ?? 0),
                'Tes Teknis'     => (float) ($ew?->technical_weight ?? 0),
            ],
            'thresholds'  => [
                'cv'         => $ew?->cv_min_threshold !== null ? (float) $ew->cv_min_threshold : null,
                'psychotest' => $ew?->psychotest_min_threshold !== null ? (float) $ew->psychotest_min_threshold : null,
                'technical'  => $ew?->technical_min_threshold !== null ? (float) $ew->technical_min_threshold : null,
            ],
            'skills'       => $pos->skills ?? [],
            'requirements' => $requirements,
        ];
    }
}
