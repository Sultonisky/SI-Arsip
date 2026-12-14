<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/133.0.0.0 Safari/537.36';

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
            ->withHeaders([
                'User-Agent' => $userAgent,
                'Referer' => 'https://siarsip.test/login?token=do-not-store',
            ])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $auditLog = AuditLog::query()->where('action', 'login.succeeded')->firstOrFail();

        $this->assertSame($user->id, $auditLog->user_id);
        $this->assertSame($user->name, $auditLog->actor_name);
        $this->assertSame('203.0.113.42', $auditLog->ip_address);
        $this->assertSame($userAgent, $auditLog->user_agent);
        $this->assertSame('Google Chrome', $auditLog->browser);
        $this->assertSame('133.0.0.0', $auditLog->browser_version);
        $this->assertSame('Windows', $auditLog->platform);
        $this->assertSame('10.0', $auditLog->platform_version);
        $this->assertSame('Desktop', $auditLog->device_type);
        $this->assertSame('siarsip.test', $auditLog->referrer_host);
        $this->assertNotEmpty($auditLog->request_id);
    }

    public function test_unverified_users_can_authenticate_and_access_the_dashboard(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->get(route('dashboard', absolute: false))->assertOk();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'actor_name' => null,
            'action' => 'login.failed',
            'method' => 'POST',
            'status_code' => 302,
        ]);
    }

    public function test_inactive_users_cannot_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
            'nrp_nip' => 'TSTUSER001',
        ]);

        $this->post('/login', [
            'email' => $user->nrp_nip,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'Akun personel Anda dinonaktifkan. Hubungi administrator.',
        ]);

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login.failed',
            'user_id' => null,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'login.succeeded',
            'user_id' => $user->id,
        ]);
    }

    public function test_inactive_users_with_invalid_credentials_receive_the_generic_error(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);

        $this->assertGuest();
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'login.succeeded',
            'user_id' => $user->id,
        ]);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'actor_name' => $user->name,
            'action' => 'logout.succeeded',
            'method' => 'POST',
            'status_code' => 302,
        ]);
    }
}
