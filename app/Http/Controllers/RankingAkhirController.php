<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;

class RankingAkhirController extends Controller
{
    use MapsCandidate;

    public function __invoke(\Illuminate\Http\Request $request)
    {
        $posFilter = $request->query('posisi');

        // Mode 1: Tampilkan Daftar Posisi
        if (! $posFilter || $posFilter === 'all') {
            $applications = $this->loadApplications(['activeFinalResult']);
            $groupedStats = [];
            $lastScoredAt = null;

            foreach ($applications as $app) {
                if ($app->activeFinalResult === null) {
                    continue;
                }

                $mapped = $this->mapCandidate($app);
                $key = $mapped['positionKey'];

                if (!isset($groupedStats[$key])) {
                    $groupedStats[$key] = ['highly' => 0, 'rec' => 0, 'not_rec' => 0, 'total' => 0];
                }

                $cat = $mapped['finalCategory'] ?? '';
                if ($cat === 'Highly Recommended') $groupedStats[$key]['highly']++;
                elseif ($cat === 'Recommended') $groupedStats[$key]['rec']++;
                elseif ($cat === 'Not Recommended') $groupedStats[$key]['not_rec']++;

                $groupedStats[$key]['total']++;

                if ($app->activeFinalResult?->evaluated_at) {
                    $ts = \Carbon\Carbon::parse($app->activeFinalResult->evaluated_at);
                    if (! $lastScoredAt || $ts->gt($lastScoredAt)) {
                        $lastScoredAt = $ts;
                    }
                }
            }

            return view('pages.ranking-akhir', [
                'viewMode'     => 'index',
                'positions'    => $this->loadPositions(),
                'groupedStats' => $groupedStats,
                'lastScoredAt' => $lastScoredAt,
            ]);
        }

        // Mode 2: Tampilkan Detail Posisi
        $wheres = [
            fn($q) => $q->whereHas('position', fn($q) => $q->where('slug', $posFilter))
        ];

        $applications = $this->loadApplications(['activeFinalResult'], $wheres);

        $candidates = [];
        $lastScoredAt = null;

        foreach ($applications as $app) {
            if ($app->activeFinalResult === null) {
                continue;
            }

            $candidates[] = $this->mapCandidate($app);

            if ($app->activeFinalResult?->evaluated_at) {
                $ts = \Carbon\Carbon::parse($app->activeFinalResult->evaluated_at);
                if (! $lastScoredAt || $ts->gt($lastScoredAt)) {
                    $lastScoredAt = $ts;
                }
            }
        }

        usort($candidates, fn($a, $b) =>
            ($a['finalRank'] ?? $a['rank'] ?? PHP_INT_MAX) <=> ($b['finalRank'] ?? $b['rank'] ?? PHP_INT_MAX)
        );

        $allPositions = $this->loadPositions();
        $position = collect($allPositions)->firstWhere('key', $posFilter);

        if (! $position) {
            abort(404, 'Posisi tidak ditemukan');
        }

        return view('pages.ranking-akhir', [
            'viewMode'    => 'detail',
            'position'    => $position,
            'candidates'  => $candidates,
            'lastScoredAt' => $lastScoredAt,
        ]);
    }
}
