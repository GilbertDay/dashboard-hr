<?php

namespace App\Jobs;

use App\Models\FinalResult;
use App\Support\LogsActivity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class TriggerFinalScoringJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        public string $applicationId,
        public string $candidateName,
    ) {}

    public function handle(): void
    {
        $djangoUrl = rtrim(config('app.django_url', env('DJANGO_URL', 'http://localhost:8000')), '/');

        $response = Http::timeout(90)->post("{$djangoUrl}/api/final-scoring/{$this->applicationId}");

        if ($response->successful()) {
            FinalResult::where('application_id', $this->applicationId)
                ->update(['status_active' => true]);

            LogsActivity::record(
                'ranking-akhir',
                'trigger',
                "AI Final Scoring selesai: {$this->candidateName}",
                'Application',
                $this->applicationId,
            );
        } else {
            $this->fail(new \RuntimeException(
                "Django returned {$response->status()} for application {$this->applicationId}"
            ));
        }
    }

    public function failed(\Throwable $e): void
    {
        LogsActivity::record(
            'ranking-akhir',
            'trigger',
            "AI Final Scoring GAGAL: {$this->candidateName} — {$e->getMessage()}",
            'Application',
            $this->applicationId,
        );
    }
}
