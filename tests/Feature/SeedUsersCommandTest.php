<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SeedUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_imports_personnel_with_direct_permissions_from_private_json(): void
    {
        config(['seeding.users_password' => 'sample-import-password']);

        $file = 'personnel-test-'.Str::uuid().'.json';
        $directory = storage_path('app/private');

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->fail('Unable to prepare the private storage directory.');
        }

        $path = $directory.DIRECTORY_SEPARATOR.$file;
        $records = [
            [
                'name' => 'Sample Imported User One',
                'email' => 'sample.imported.one@example.test',
                'nrp_nip' => 'TST-IMPORT-001',
                'role' => 'kasubbag',
                'direct_permissions' => ['manage-roles', 'upload-dokumen'],
            ],
            [
                'name' => 'Sample Imported User Two',
                'email' => 'sample.imported.two@example.test',
                'role' => 'kasubbag',
                'permissions' => ['view-terbatas'],
            ],
        ];

        try {
            if (file_put_contents($path, json_encode($records, JSON_THROW_ON_ERROR)) === false) {
                $this->fail('Unable to write the fictional personnel test file.');
            }

            $this->artisan('seed:users', ['--file' => $file])
                ->expectsOutput('Imported 2 personnel accounts.')
                ->assertExitCode(0);
        } finally {
            if (is_file($path) && ! unlink($path)) {
                $this->fail('Unable to remove the fictional personnel test file.');
            }
        }

        $firstUser = User::where('email', 'sample.imported.one@example.test')->firstOrFail();
        $secondUser = User::where('email', 'sample.imported.two@example.test')->firstOrFail();

        $this->assertTrue($firstUser->hasRole('User'));
        $this->assertTrue($firstUser->hasDirectPermission('manage_users'));
        $this->assertTrue($firstUser->hasDirectPermission('upload-dokumen'));
        $this->assertFalse($firstUser->hasDirectPermission('view-terbatas'));
        $this->assertTrue($secondUser->hasRole('User'));
        $this->assertTrue($secondUser->hasDirectPermission('view-terbatas'));
        $this->assertFalse($secondUser->hasDirectPermission('upload-dokumen'));
        $this->assertTrue(Hash::check('sample-import-password', $firstUser->password));
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('role_has_permissions', 0);
    }

    public function test_command_requires_force_before_importing_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('seed:users')
            ->expectsOutput('Use --force to import personnel in production.')
            ->assertExitCode(1);
    }
}
