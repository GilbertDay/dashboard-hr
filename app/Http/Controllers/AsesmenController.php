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
                $mapped = $this->mapCandidate($app);
                if ($mapped['category'] !== 'Not Recommended') {
                    $groupedCounts[$mapped['positionKey']] = ($groupedCounts[$mapped['positionKey']] ?? 0) + 1;
                }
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
            $mapped = $this->mapCandidate($app);
            if ($mapped['category'] !== 'Not Recommended') {
                $candidates[] = $mapped;
            }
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
        $validated = $request->validate([
            'psychotest_score' => 'nullable|numeric|min:0|max:100',
            'technical_score'  => 'nullable|numeric|min:0|max:100',
        ]);

        $result = \App\Models\AssessmentResult::where('application_id', $applicationId)->first();

        if ($result) {
            $result->update([
                'input_by_hr_id'   => auth()->id(),
                'psychotest_score' => $validated['psychotest_score'],
                'technical_score'  => $validated['technical_score'],
                'test_date'        => now(),
            ]);
        } else {
            \App\Models\AssessmentResult::create([
                'id'               => \Illuminate\Support\Str::uuid()->toString(),
                'application_id'   => $applicationId,
                'input_by_hr_id'   => auth()->id(),
                'psychotest_score' => $validated['psychotest_score'],
                'technical_score'  => $validated['technical_score'],
                'test_date'        => now(),
            ]);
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
