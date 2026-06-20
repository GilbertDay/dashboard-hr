<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dashboard_returns_200(): void
    {
        $this->get(route('page.dashboard'))->assertOk();
    }

    public function test_dashboard_passes_correct_view_keys(): void
    {
        $response = $this->get(route('page.dashboard'));
        $response->assertViewHasAll(['candidates', 'positions', 'knowledgeBase']);
    }

    public function test_dashboard_candidates_have_required_keys(): void
    {
        $response   = $this->get(route('page.dashboard'));
        $candidates = $response->viewData('candidates');
        $this->assertNotEmpty($candidates);
        $this->assertArrayHasKey('positionKey', $candidates[0]);
        $this->assertArrayHasKey('cvScore', $candidates[0]);
        $this->assertArrayHasKey('category', $candidates[0]);
        $this->assertArrayHasKey('assessment', $candidates[0]);
    }

    public function test_dashboard_candidates_limited_to_6(): void
    {
        $response   = $this->get(route('page.dashboard'));
        $candidates = $response->viewData('candidates');
        $this->assertLessThanOrEqual(6, count($candidates));
    }

    public function test_dashboard_positions_have_required_keys(): void
    {
        $response  = $this->get(route('page.dashboard'));
        $positions = $response->viewData('positions');
        $this->assertNotEmpty($positions);
        $this->assertArrayHasKey('key', $positions[0]);
        $this->assertArrayHasKey('weights', $positions[0]);
    }
}
