<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;
use App\Models\Application;
use App\Support\LogsActivity;

class AsesmenController extends Controller
{
    use MapsCandidate;

    public function index(\Illuminate\Http\Request $request)
    {
        $posFilter = $request->query('posisi');

        // Mode 1: Tampilkan Daftar Posisi
        if (! $posFilter || $posFilter === 'all') {
            $applications = $this->loadApplications();
            $groupedCounts = [];
            foreach ($applications as $app) {
                if (!in_array($app->stage_status, ['assessment', 'final_scoring', 'completed'])) {
                    continue;
                }
                $mapped = $this->mapCandidate($app);
                $groupedCounts[$mapped['positionKey']] = ($groupedCounts[$mapped['positionKey']] ?? 0) + 1;
            }

            return view('pages.asesmen', [
                'viewMode'      => 'index',
                'positions'     => $this->loadPositions(),
                'groupedCounts' => $groupedCounts,
            ]);
        }

        // Mode 2: Tampilkan Form Input untuk Posisi Spesifik
        $wheres = [
            fn($q) => $q->whereHas('position', fn($q) => $q->where('slug', $posFilter))
        ];

        $applications = $this->loadApplications([], $wheres);

        $candidates = [];
        foreach ($applications as $app) {
            if (!in_array($app->stage_status, ['assessment', 'final_scoring', 'completed'])) {
                continue;
            }
            $candidates[] = $this->mapCandidate($app);
        }

        usort($candidates, fn($a, $b) => ($a['rank'] ?? PHP_INT_MAX) <=> ($b['rank'] ?? PHP_INT_MAX));

        $allPositions = $this->loadPositions();
        $position = collect($allPositions)->firstWhere('key', $posFilter);

        if (! $position) {
            abort(404, 'Posisi tidak ditemukan');
        }

        return view('pages.asesmen', [
            'viewMode'   => 'detail',
            'position'   => $position,
            'candidates' => $candidates,
        ]);
    }

    public function store(\Illuminate\Http\Request $request, $applicationId)
    {
        $discOptions = ['D','I','S','C','DI','DC','DS','ID','IS','IC','SD','SI','SC','CD','CI','CS'];

        $validated = $request->validate([
            'psychotest_score' => 'nullable|numeric|min:0|max:100',
            'disc_type'        => 'nullable|in:' . implode(',', $discOptions),
            'technical_score'  => 'nullable|numeric|min:0|max:100',
            'hr_notes'         => 'nullable|string|max:2000',
        ]);

        $payload = [
            'input_by_hr_id'   => auth()->id(),
            'psychotest_score' => $validated['psychotest_score'] ?? null,
            'disc_type'        => $validated['disc_type'] ?? null,
            'technical_score'  => $validated['technical_score'] ?? null,
            'hr_notes'         => $validated['hr_notes'] ?? null,
            'test_date'        => now(),
        ];

        $result = \App\Models\AssessmentResult::where('application_id', $applicationId)->first();

        if ($result) {
            $result->update($payload);
        } else {
            \App\Models\AssessmentResult::create(array_merge($payload, [
                'id'             => \Illuminate\Support\Str::uuid()->toString(),
                'application_id' => $applicationId,
            ]));
        }

        $app = Application::with(['candidate', 'position'])->find($applicationId);
        $candidateName = $app?->candidate?->full_name ?? 'Kandidat';
        $positionName  = $app?->position?->name ?? 'Posisi';
        LogsActivity::record('asesmen', 'input', "Input skor asesmen: {$candidateName} - {$positionName}", 'Application', $applicationId);

        return back()
            ->withFragment('kandidat-' . $applicationId)
            ->with('success', 'Skor asesmen berhasil disimpan.');
    }
}
