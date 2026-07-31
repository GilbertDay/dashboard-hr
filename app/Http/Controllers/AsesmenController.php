<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;
use App\Models\Application;
use App\Models\FinalResult;
use App\Support\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AsesmenController extends Controller
{
    use MapsCandidate;

    public function index(Request $request)
    {
        $posFilter = $request->query('posisi');

        // Mode 1: Tampilkan Daftar Posisi
        if (! $posFilter || $posFilter === 'all') {
            $applications = $this->loadApplications(['activeFinalResult']);
            $groupedCounts = [];
            foreach ($applications as $app) {
                if (!in_array($app->stage_status, ['assessment', 'final_scoring', 'completed'])) {
                    continue;
                }
                if ($app->activeFinalResult !== null) {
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

        $applications = $this->loadApplications(['activeFinalResult'], $wheres);

        $candidates = [];
        foreach ($applications as $app) {
            if (!in_array($app->stage_status, ['assessment', 'final_scoring', 'completed'])) {
                continue;
            }
            if ($app->activeFinalResult !== null) {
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

    public function store(Request $request, $applicationId)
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

        // Invalidate active final result — candidate re-enters scoring queue
        FinalResult::where('application_id', $applicationId)
            ->where('status_active', true)
            ->update(['status_active' => false]);

        $app = Application::with(['candidate', 'position'])->find($applicationId);
        $candidateName = $app?->candidate?->full_name ?? 'Kandidat';
        $positionName  = $app?->position?->name ?? 'Posisi';
        LogsActivity::record('asesmen', 'input', "Input skor asesmen: {$candidateName} - {$positionName}", 'Application', $applicationId);

        return back()
            ->withFragment('kandidat-' . $applicationId)
            ->with('success', 'Skor asesmen berhasil disimpan.');
    }

    public function triggerScoring(Request $request)
    {
        $validated = $request->validate([
            'application_ids'   => 'required|array|min:1',
            'application_ids.*' => 'required|string|exists:applications,id',
            'posisi'            => 'required|string',
        ]);

        $djangoUrl = rtrim(config('app.django_url', env('DJANGO_URL', 'http://localhost:8000')), '/');
        $failed = [];

        foreach ($validated['application_ids'] as $appId) {
            try {
                $response = Http::timeout(30)->post("{$djangoUrl}/api/final-scoring/{$appId}");

                if (! $response->successful()) {
                    $failed[] = $appId;
                } else {
                    // Reset status_active in case Django upserted the existing inactive row
                    FinalResult::where('application_id', $appId)
                        ->update(['status_active' => true]);
                }
            } catch (\Exception $e) {
                $failed[] = $appId;
            }
        }

        $successCount = count($validated['application_ids']) - count($failed);
        LogsActivity::record('ranking-akhir', 'trigger', "Trigger AI Final Scoring: {$successCount} kandidat berhasil", null, null);

        $msg = $failed
            ? "AI Scoring dipicu untuk {$successCount} kandidat. " . count($failed) . " gagal."
            : "AI Scoring berhasil dipicu untuk {$successCount} kandidat.";

        return redirect()
            ->route('page.ranking-akhir', ['posisi' => $validated['posisi']])
            ->with($failed ? 'warning' : 'success', $msg);
    }

    public function invalidate(Request $request, $applicationId)
    {
        $app = Application::with(['candidate', 'position'])->findOrFail($applicationId);

        FinalResult::where('application_id', $applicationId)
            ->where('status_active', true)
            ->update(['status_active' => false]);

        $candidateName = $app->candidate->full_name;
        $positionName  = $app->position->name;
        LogsActivity::record('asesmen', 'invalidate', "Reset final scoring: {$candidateName} - {$positionName}", 'Application', $applicationId);

        return redirect()
            ->route('page.asesmen', ['posisi' => $app->position->slug])
            ->with('success', "Skor asesmen {$candidateName} siap diedit ulang.");
    }
}
