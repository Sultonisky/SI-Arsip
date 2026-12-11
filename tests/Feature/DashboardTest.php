<?php

namespace Tests\Feature;

use App\Models\ArchiveYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_real_archive_summary_and_limited_safe_recent_years(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            2021 => false,
            2022 => false,
            2023 => false,
            2024 => false,
            2025 => true,
            2026 => true,
        ] as $year => $isActive) {
            ArchiveYear::query()->create([
                'year' => $year,
                'title' => "Arsip {$year}",
                'gdrive_folder_id' => "test-folder-{$year}",
                'is_active' => $isActive,
            ]);
        }

        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('archiveSummary.totalYears', 6)
                ->where('archiveSummary.activeYears', 2)
                ->has('archiveSummary.recentYears', 5)
                ->where('archiveSummary.recentYears.0.year', 2026)
                ->where('archiveSummary.recentYears.4.year', 2022)
                ->missing('archiveSummary.recentYears.0.gdrive_folder_id'));
    }
}
