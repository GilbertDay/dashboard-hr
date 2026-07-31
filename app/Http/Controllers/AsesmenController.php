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
            $applications = $this->loadApplications();
            $groupedCounts = [];
            $groupedProcessing = [];

            foreach ($applications as $app) {
                if (! in_array($app->stage_status, ['assessment', 'final_scoring'])) {
                    continue;
                }
                $key = $app->position->slug;
                if ($app->stage_status === 'assessment') {
                    $groupedCounts[$key] = ($groupedCounts[$key] ?? 0) + 1;
                } else {
                    $groupedProcessing[$key] = ($groupedProcessing[$key] ?? 0) + 1;
                }
            }

            return view('pages.asesmen', [
                'viewMode'          => 'index',
                'positions'         => $this->loadPositions(),
                'groupedCounts'     => $groupedCounts,
                'groupedProcessing' => $groupedProcessing,
            ]);
        }

        // Mode 2: Tampilkan Form Input untuk Posisi Spesifik
        $wheres = [
            fn($q) => $q->whereHas('position', fn($q) => $q->where('slug', $posFilter))
        ];

        $applications = $this->loadApplications([], $wheres);

        $candidates = [];
        foreach ($applications as $app) {
            if (! in_array($app->stage_status, ['assessment', 'final_scoring'])) {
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

        $showPsikotes  = ($position['weights']['Psikotes'] ?? 0) > 0;
        $showTeknis    = ($position['weights']['Tes Teknis'] ?? 0) > 0;
        $hasProcessing = collect($candidates)->contains(fn($c) => $c['stageStatus'] === 'final_scoring');
        $canTrigger    = ! $hasProcessing && collect($candidates)->contains(function ($c) use ($showPsikotes, $showTeknis) {
            return $c['stageStatus'] === 'assessment'
                && (! $showPsikotes || ! is_null($c['assessment']['psikotes']))
                && (! $showTeknis   || ! is_null($c['assessment']['teknis']));
        });

        return view('pages.asesmen', [
            'viewMode'      => 'detail',
            'position'      => $position,
            'candidates'    => $candidates,
            'hasProcessing' => $hasProcessing,
            'canTrigger'    => $canTrigger,
        ]);
    }

    public function store(Request $request, $applicationId)
    {
        $discOptions = ['D', 'I', 'S', 'C', 'DI', 'DC', 'DS', 'ID', 'IS', 'IC', 'SD', 'SI', 'SC', 'CD', 'CI', 'CS'];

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
            'posisi' => 'required|string',
        ]);

        $slug = $validated['posisi'];

        $position  = \App\Models\Position::where('slug', $slug)->firstOrFail();
        $djangoUrl = rtrim(config('app.django_url'), '/');

        $readyCount = Application::whereHas('position', fn($q) => $q->where('slug', $slug))
            ->where('stage_status', 'assessment')
            ->count();

        if ($readyCount === 0) {
            return redirect()
                ->route('page.asesmen', ['posisi' => $slug])
                ->with('warning', 'Tidak ada kandidat yang siap untuk di-scoring.');
        }

        // Call Django first — Django reads stage_status=assessment from DB
        try {
            $url = "{$djangoUrl}/api/final-scoring/position/{$position->id}";
            $response = Http::timeout(30)->post($url);

            if (! in_array($response->status(), [200, 202])) {
                throw new \RuntimeException("HTTP {$response->status()}: " . substr($response->body(), 0, 200));
            }
        } catch (\Exception $e) {
            return redirect()
                ->route('page.asesmen', ['posisi' => $slug])
                ->with('warning', 'Gagal menghubungi server AI. Silakan coba lagi. (' . $e->getMessage() . ')');
        }

        // Django acknowledged — mark candidates as processing
        $updated = Application::whereHas('position', fn($q) => $q->where('slug', $slug))
            ->where('stage_status', 'assessment')
            ->update(['stage_status' => 'final_scoring']);

        LogsActivity::record('ranking-akhir', 'trigger', "Trigger AI Final Scoring posisi {$slug}: {$updated} kandidat", null, null);

        return redirect()
            ->route('page.asesmen', ['posisi' => $slug])
            ->with('info', "AI Scoring sedang diproses untuk {$updated} kandidat. Halaman ini akan diperbarui otomatis setelah selesai.");
    }

    public function invalidate(Request $request, $applicationId)
    {
        $app = Application::with(['candidate', 'position'])->findOrFail($applicationId);

        $app->update(['stage_status' => 'assessment']);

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
