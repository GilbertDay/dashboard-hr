<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MapsCandidate;
use App\Models\Application;
use App\Models\KnowledgeBaseContent;

class DashboardController extends Controller
{
    use MapsCandidate;

    public function __invoke()
    {
        $recentApplications = Application::with([
            'candidate',
            'position',
            'cvProfile',
            'initialScreeningResult',
            'assessmentResult',
            'finalResult',
            'alternativePositions.position',
        ])
            ->orderBy('applied_at', 'desc')
            ->limit(6)
            ->get();

        $candidates = $recentApplications
            ->map(fn($app) => $this->mapCandidate($app))
            ->values()
            ->all();

        $positions = $this->loadPositions();

        return view('pages.dashboard', [
            'candidates'    => $candidates,
            'positions'     => $positions,
            'knowledgeBase' => KnowledgeBaseContent::with('position')->latest()->limit(5)->get()->map(fn ($kb) => [
                'title'    => $kb->title,
                'position' => $kb->position?->name ?? '-',
                'status'   => match ($kb->sync_status) {
                    'indexed'    => 'Terindeks',
                    'processing' => 'Proses',
                    'failed'     => 'Gagal',
                    default      => 'Menunggu',
                },
                'updated'  => $kb->updated_at?->diffForHumans() ?? '-',
            ])->all(),
        ]);
    }
}
