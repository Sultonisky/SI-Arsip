<?php

namespace Tests\Feature;

use App\Models\GoogleDriveConnection;
use App\Models\User;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class GoogleDriveOAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_oauth_url_requests_offline_drive_access_and_consent(): void
    {
        config([
            'services.google_drive.client_id' => 'sample-client-id',
            'services.google_drive.client_secret' => 'sample-client-secret',
            'services.google_drive.redirect_uri' => 'http://localhost/google/drive/callback',
        ]);

        $authorizationUrl = app(GoogleDriveService::class)->createAuthorizationUrl('sample-state');
        parse_str(parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        $this->assertSame('sample-client-id', $query['client_id']);
        $this->assertSame('offline', $query['access_type']);
        $this->assertSame('consent', $query['prompt']);
        $this->assertSame('sample-state', $query['state']);
        $this->assertSame('https://www.googleapis.com/auth/drive', $query['scope']);
    }

    public function test_authorized_archive_manager_is_redirected_to_google_and_state_is_saved(): void
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo(Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]));

        $driveService = $this->mock(GoogleDriveService::class);
        $state = $this->startOAuthFlow($manager, $driveService);

        $this->assertDatabaseHas('google_drive_oauth_states', [
            'state_hash' => hash('sha256', $state),
            'user_id' => $manager->id,
        ]);
    }

    public function test_user_without_archive_management_permission_cannot_start_google_oauth(): void
    {
        $user = User::factory()->create();

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldNotReceive('isOAuthConfigured');
        $driveService->shouldNotReceive('createAuthorizationUrl');

        $this->actingAs($user)
            ->get(route('google-drive.redirect'))
            ->assertForbidden();
    }

    public function test_callback_persists_google_refresh_token_encrypted(): void
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo(Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]));

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('exchangeAuthorizationCode')
            ->once()
            ->with('sample-authorization-code')
            ->andReturn('sample-refresh-token');
        $state = $this->startOAuthFlow($manager, $driveService);

        $this->get(route('google-drive.callback', [
            'state' => $state,
            'code' => 'sample-authorization-code',
        ]))
            ->assertRedirect(route('arsip.index'));

        $this->assertDatabaseCount('google_drive_connections', 1);
        $connection = GoogleDriveConnection::query()->firstOrFail();
        $this->assertSame('sample-refresh-token', $connection->refresh_token);
        $this->assertArrayNotHasKey('refresh_token', $connection->toArray());
        $this->assertNotSame(
            'sample-refresh-token',
            DB::table('google_drive_connections')->value('refresh_token')
        );
        $this->assertDatabaseMissing('google_drive_oauth_states', [
            'state_hash' => hash('sha256', $state),
        ]);
    }

    public function test_callback_rejects_invalid_oauth_state_before_exchanging_code(): void
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo(Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]));

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldNotReceive('exchangeAuthorizationCode');
        $this->startOAuthFlow($manager, $driveService);

        $this->get(route('google-drive.callback', [
            'state' => 'unexpected-state',
            'code' => 'sample-authorization-code',
        ]))
            ->assertForbidden();

        $this->assertDatabaseCount('google_drive_connections', 0);
    }

    public function test_user_without_archive_management_permission_cannot_complete_google_oauth(): void
    {
        $user = User::factory()->create();

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldNotReceive('exchangeAuthorizationCode');

        $this->actingAs($user)
            ->get(route('google-drive.callback', [
                'state' => 'sample-state',
                'code' => 'sample-authorization-code',
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('google_drive_connections', 0);
    }

    private function startOAuthFlow(User $manager, GoogleDriveService $driveService): string
    {
        $state = null;
        $driveService->shouldReceive('isOAuthConfigured')->once()->andReturn(true);
        $driveService->shouldReceive('createAuthorizationUrl')
            ->once()
            ->withArgs(fn (string $generatedState): bool => Str::length($generatedState) === 40)
            ->andReturnUsing(function (string $generatedState) use (&$state): string {
                $state = $generatedState;

                return 'https://accounts.google.test/oauth';
            });

        $this->actingAs($manager)
            ->get(route('google-drive.redirect'))
            ->assertRedirect('https://accounts.google.test/oauth');

        $this->assertIsString($state);

        return $state;
    }
}
