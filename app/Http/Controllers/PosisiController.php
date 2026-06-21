<?php

namespace App\Http\Controllers;

use App\Models\EvaluationWeight;
use App\Models\Position;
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
            'cv_weight'          => ['nullable', 'numeric', 'min:0', 'max:100'],
            'psychotest_weight'  => ['nullable', 'numeric', 'min:0', 'max:100'],
            'technical_weight'   => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interview_weight'   => ['nullable', 'numeric', 'min:0', 'max:100'],
            'skills'             => ['nullable', 'array'],
            'skills.*'           => ['string', 'max:100'],
            'requirements'       => ['nullable', 'array'],
            'requirements.*'     => ['string', 'max:255'],
        ]);

        $weights = [
            $validated['cv_weight'] ?? null,
            $validated['psychotest_weight'] ?? null,
            $validated['technical_weight'] ?? null,
            $validated['interview_weight'] ?? null,
        ];
        $filledWeights = array_filter($weights, fn ($w) => $w !== null && $w !== '');

        if (count($filledWeights) === 4) {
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
                'interview_weight'         => $validated['interview_weight'] ?: null,
                'cv_min_threshold'         => null,
                'psychotest_min_threshold' => null,
                'technical_min_threshold'  => null,
                'updated_at'               => now(),
            ]);
        }

        return redirect()->route('page.posisi')
            ->with('success', "Posisi \"{$position->name}\" berhasil ditambahkan.");
    }

    public function show(string $slug)
    {
        $pos = Position::with(['evaluationWeight', 'applications'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.posisi-detail', ['pos' => $this->mapPosition($pos)]);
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
            'weights'         => [
                'CV / Screening' => (float) ($ew?->cv_weight ?? 0),
                'Psikotes'       => (float) ($ew?->psychotest_weight ?? 0),
                'Tes Teknis'     => (float) ($ew?->technical_weight ?? 0),
                'Wawancara'      => (float) ($ew?->interview_weight ?? 0),
            ],
            'skills'       => $pos->skills ?? [],
            'requirements' => $requirements,
        ];
    }
}
