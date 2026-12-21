<?php

namespace Tests\Feature;

use App\Models\ArchiveYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'upload-dokumen',
            'manage-arsip',
            'view-rahasia',
            'view-terbatas',
            'manage_users',
            'view_upload_pending',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        foreach (['Super Admin', 'Admin', 'User'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        ArchiveYear::query()->create([
            'year' => '2026',
            'title' => 'Arsip 2026',
            'gdrive_folder_id' => 'test-folder-2026',
            'is_active' => true,
        ]);
    }

    public function test_unrestricted_file_upload_is_blocked_for_malicious_extensions(): void
    {
        Storage::fake('local');

        $admin = $this->userWithPermissions(['upload-dokumen']);

        // Test PHP script upload rejection
        $responsePhp = $this->actingAs($admin)->post('/upload', [
            'title' => 'Test Malicious Script',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'file' => UploadedFile::fake()->create('exploit.php', 100, 'application/x-php'),
        ]);

        $responsePhp->assertSessionHasErrors('file');

        // Test Executable upload rejection
        $responseExe = $this->actingAs($admin)->post('/upload', [
            'title' => 'Test Executable',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
        ]);

        $responseExe->assertSessionHasErrors('file');

        // Test SVG upload rejection (prevent stored XSS)
        $responseSvg = $this->actingAs($admin)->post('/upload', [
            'title' => 'Test SVG Vector',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'file' => UploadedFile::fake()->create('vector.svg', 100, 'image/svg+xml'),
        ]);

        $responseSvg->assertSessionHasErrors('file');
    }

    public function test_valid_pdf_file_upload_passes_validation(): void
    {
        Storage::fake('local');

        $admin = $this->userWithPermissions(['upload-dokumen']);

        $response = $this->actingAs($admin)->post('/upload', [
            'title' => 'Surat Resmi Rahasia',
            'description' => 'Dokumen resmi Kementerian Pertahanan',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'rahasia',
            'file' => UploadedFile::fake()->create('dokumen_resmi.pdf', 500, 'application/pdf'),
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('upload.create'));
    }

    public function test_valid_jpeg_and_png_scan_uploads_pass_validation(): void
    {
        Storage::fake('local');

        $admin = $this->userWithPermissions(['upload-dokumen']);

        foreach (['scan.jpg', 'scan.png'] as $filename) {
            $response = $this->actingAs($admin)->post('/upload', [
                'title' => 'Surat hasil pemindaian',
                'description' => 'Salinan hasil pemindaian dokumen.',
                'year' => '2026',
                'type' => 'masuk',
                'classification' => 'biasa',
                'file' => UploadedFile::fake()->image($filename, 10, 10),
            ]);

            $response->assertSessionHasNoErrors();
            $response->assertRedirect(route('upload.create'));
        }

        $this->assertDatabaseHas('pending_uploads', [
            'original_filename' => 'scan.jpg',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('pending_uploads', [
            'original_filename' => 'scan.png',
            'status' => 'pending',
        ]);
        $this->assertCount(2, Storage::disk('local')->allFiles('uploads/pending'));
    }

    public function test_uploads_over_50mb_are_rejected_without_storing_the_file(): void
    {
        Storage::fake('local');

        $admin = $this->userWithPermissions(['upload-dokumen']);

        $response = $this->actingAs($admin)->post('/upload', [
            'title' => 'Dokumen terlalu besar',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'file' => UploadedFile::fake()->create('dokumen_besar.pdf', 51201, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('pending_uploads', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('uploads/pending'));
    }

    public function test_regular_user_cannot_change_archive_file_status(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('User');

        $response = $this->actingAs($viewer)->put('/arsip/file/gdrive-file-id-123/status', [
            'is_active' => false,
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
        ]);

        $response->assertForbidden();
    }

    public function test_regular_user_cannot_rename_archive_file(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('User');

        $response = $this->actingAs($viewer)->put('/arsip/file/gdrive-file-id-123', [
            'name' => 'Renamed Archive Title',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
        ]);

        $response->assertStatus(403);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');
        $user->givePermissionTo($permissions);

        return $user;
    }
}
