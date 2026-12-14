<?php

namespace Tests\Feature;

use App\Models\PendingUpload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UploadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_upload_table_filters_and_paginates_only_pending_records(): void
    {
        $admin = User::factory()->create(['name' => 'Table Administrator']);
        $admin->assignRole(Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']));
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'upload-dokumen', 'guard_name' => 'web']));
        $uploader = User::factory()->create(['name' => 'Sample Uploader']);

        for ($index = 1; $index <= 11; $index++) {
            $this->createPendingUpload($uploader, [
                'title' => "Report {$index}",
                'year' => '2026',
                'type' => 'masuk',
                'classification' => 'biasa',
                'description' => $index === 1 ? 'Rincian untuk laporan pertama.' : null,
            ]);
        }

        $this->createPendingUpload($uploader, [
            'title' => 'Report from another year',
            'year' => '2025',
            'type' => 'keluar',
            'classification' => 'rahasia',
        ]);
        $this->createPendingUpload($uploader, [
            'title' => 'Approved report',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('upload.index', [
                'search' => 'Report',
                'year' => '2026',
                'type' => 'masuk',
                'classification' => 'biasa',
                'page' => 2,
            ]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Upload/Index')
                ->where('pendingUploads.total', 11)
                ->where('pendingUploads.current_page', 2)
                ->has('pendingUploads.data', 1)
                ->where('pendingUploads.data.0.title', 'Report 1')
                ->where('pendingUploads.data.0.description', 'Rincian untuk laporan pertama.')
                ->where('pendingCount', 12)
                ->where('filters.year', '2026')
                ->where('filters.type', 'masuk')
                ->where('filters.classification', 'biasa'));
    }

    private function createPendingUpload(User $uploader, array $attributes = []): PendingUpload
    {
        return PendingUpload::query()->create(array_merge([
            'title' => 'Sample report',
            'description' => null,
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'original_filename' => 'sample-report.pdf',
            'stored_filename' => 'sample-report.pdf',
            'status' => 'pending',
            'uploaded_by' => $uploader->id,
        ], $attributes));
    }
}
