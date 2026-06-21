<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RekapController extends Controller
{
    use MapsCandidate;

    public function __invoke(Request $request)
    {
        // Collect available months from DB for the filter dropdown (DB-agnostic)
        $availableMonths = Application::orderBy('applied_at', 'desc')
            ->pluck('applied_at')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
            ->unique()
            ->values()
            ->all();

        $selectedMonth = $request->query('bulan');
        if ($selectedMonth && ! in_array($selectedMonth, $availableMonths)) {
            $selectedMonth = null;
        }

        $wheres = [];
        if ($selectedMonth) {
            [$year, $month] = explode('-', $selectedMonth);
            $wheres[] = fn ($q) => $q->whereYear('applied_at', $year)->whereMonth('applied_at', $month);
        }

        $applications = $this->loadApplications([], $wheres);

        $candidates = $applications
            ->map(fn ($app) => $this->mapCandidate($app))
            ->sortBy([
                fn ($a, $b) => ($a['finalRank'] ?? PHP_INT_MAX) <=> ($b['finalRank'] ?? PHP_INT_MAX),
                fn ($a, $b) => ($a['rank'] ?? PHP_INT_MAX) <=> ($b['rank'] ?? PHP_INT_MAX),
            ])
            ->values()
            ->all();

        $positions = $this->loadPositions();

        // Override applicant counts per position to reflect the active month filter
        if ($selectedMonth) {
            $countsByPos = $applications->groupBy(fn ($app) => $app->position->slug)
                ->map->count();
            $positions = array_map(function ($pos) use ($countsByPos) {
                $pos['applicants'] = $countsByPos[$pos['key']] ?? 0;
                return $pos;
            }, $positions);
        }

        return view('pages.rekap', [
            'candidates'      => $candidates,
            'positions'       => $positions,
            'availableMonths' => $availableMonths,
            'selectedMonth'   => $selectedMonth,
        ]);
    }
}
