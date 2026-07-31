<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;

class RankingAwalController extends Controller
{
    use MapsCandidate;

    public function __invoke(\Illuminate\Http\Request $request)
    {
        $posFilter = $request->query('posisi');

        // Mode 1: Tampilkan Daftar Posisi (Index)
        if (! $posFilter || $posFilter === 'all') {
            $applications = $this->loadApplications();
            $groupedStats = [];
            foreach ($applications as $app) {
                $mapped = $this->mapCandidate($app);
                $key = $mapped['positionKey'];

                if (!isset($groupedStats[$key])) {
                    $groupedStats[$key] = ['highly' => 0, 'rec' => 0, 'not_rec' => 0, 'total' => 0];
                }

                $cat = $mapped['category'] ?? '';
                if ($cat === 'Highly Recommended') $groupedStats[$key]['highly']++;
                elseif ($cat === 'Recommended') $groupedStats[$key]['rec']++;
                elseif ($cat === 'Not Recommended') $groupedStats[$key]['not_rec']++;

                $groupedStats[$key]['total']++;
            }

            return view('pages.ranking-awal', [
                'viewMode'     => 'index',
                'positions'    => $this->loadPositions(),
                'groupedStats' => $groupedStats,
            ]);
        }

        // Mode 2: Tampilkan Detail Posisi
        $katFilter = $request->query('kategori', 'all');
        $sortQuery = $request->query('sort', 'score_desc');

        $wheres = [
            fn($q) => $q->whereHas('position', fn($q) => $q->where('slug', $posFilter))
        ];

        $applications = $this->loadApplications([], $wheres);

        // Auto-promote: cv_score >= 80 dan masih 'screening' langsung ke 'assessment'
        foreach ($applications as $app) {
            if ($app->stage_status === 'screening' && ($app->initialScreeningResult?->cv_match_score ?? 0) >= 80) {
                $app->stage_status = 'assessment';
                $app->save();
            }
        }

        $candidates = [];
        foreach ($applications as $app) {
            $mapped = $this->mapCandidate($app);

            if ($katFilter !== 'all' && $mapped['category'] !== $katFilter) {
                continue;
            }
            $candidates[] = $mapped;
        }

        // Apply sort
        usort($candidates, function ($a, $b) use ($sortQuery) {
            if ($sortQuery === 'name_asc') {
                return $a['name'] <=> $b['name'];
            }
            if ($sortQuery === 'rank_asc') {
                return ($a['rank'] ?? PHP_INT_MAX) <=> ($b['rank'] ?? PHP_INT_MAX);
            }
            // default: score_desc (cvScore)
            return $b['cvScore'] <=> $a['cvScore'];
        });

        $allPositions = $this->loadPositions();
        $position = collect($allPositions)->firstWhere('key', $posFilter);

        if (! $position) {
            abort(404, 'Posisi tidak ditemukan');
        }

        return view('pages.ranking-awal', [
            'viewMode'   => 'detail',
            'position'   => $position,
            'candidates' => $candidates,
        ]);
    }
}
