<?php

namespace Tests\Feature;

use App\Models\ArchiveYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_active_archive_years_to_regular_users(): void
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
                ->where('archiveSummary.totalYears', 2)
                ->where('archiveSummary.activeYears', 2)
                ->has('archiveSummary.recentYears', 2)
                ->where('archiveSummary.recentYears.0.year', 2026)
                ->where('archiveSummary.recentYears.1.year', 2025)
                ->missing('archiveSummary.recentYears.0.gdrive_folder_id'));
    }

    public function test_dashboard_total_includes_inactive_archive_years_for_status_managers(): void
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo(Permission::firstOrCreate([
            'name' => 'manage_archive_status',
            'guard_name' => 'web',
        ]));

        ArchiveYear::query()->create([
            'year' => 2024,
            'title' => 'Arsip 2024',
            'gdrive_folder_id' => 'test-folder-2024',
            'is_active' => false,
        ]);
        ArchiveYear::query()->create([
            'year' => 2025,
            'title' => 'Arsip 2025',
            'gdrive_folder_id' => 'test-folder-2025',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('archiveSummary.totalYears', 2)
                ->where('archiveSummary.activeYears', 1)
                ->has('archiveSummary.recentYears', 2));
    }
}
