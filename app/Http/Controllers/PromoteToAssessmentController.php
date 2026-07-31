<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Support\LogsActivity;

class PromoteToAssessmentController extends Controller
{
    public function __invoke(string $applicationId)
    {
        $application = Application::with(['candidate', 'position'])->findOrFail($applicationId);

        if (!in_array($application->stage_status, ['assessment', 'final_scoring', 'completed'])) {
            $application->stage_status = 'assessment';
            $application->save();

            $name = $application->candidate?->full_name ?? 'Kandidat';
            $pos  = $application->position?->name ?? 'Posisi';
            LogsActivity::record('ranking-awal', 'promote', "Loloskan ke asesmen: {$name} - {$pos}", 'Application', $applicationId);
        }

        return back()->with('success', 'Kandidat berhasil diloloskan ke asesmen.');
    }
}
