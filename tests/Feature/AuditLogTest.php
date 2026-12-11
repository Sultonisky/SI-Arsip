<?php

namespace Tests\Feature;

use App\Models\ArchiveYear;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_permission_is_registered_during_migration(): void
    {
        $this->assertDatabaseHas('permissions', [
            'name' => 'view_audit_logs',
            'guard_name' => 'web',
        ]);
    }

    public function test_regular_dashboard_navigation_is_not_logged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertDatabaseMissing('audit_logs', [
            'user_id' => $user->id,
            'action' => 'dashboard',
            'method' => 'GET',
        ]);
    }

    public function test_model_observer_records_create_update_and_delete_with_changed_field_names(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);

        $archiveYear = ArchiveYear::query()->create([
            'year' => 2026,
            'title' => 'Initial title',
            'gdrive_folder_id' => 'sample-folder-id',
            'is_active' => false,
        ]);
        $archiveYearId = (string) $archiveYear->id;

        $archiveYear->update(['title' => 'Updated title']);
        $archiveYear->delete();

        $logs = AuditLog::query()
            ->where('subject_type', 'archive_year')
            ->orderBy('id')
            ->get();

        $this->assertSame([
            'archive_year.created',
            'archive_year.updated',
            'archive_year.deleted',
        ], $logs->pluck('action')->all());
        $this->assertSame(['title'], $logs[1]->changed_fields);
        $this->assertSame($actor->id, $logs[1]->user_id);
        $this->assertSame($archiveYearId, $logs[1]->subject_id);
        $this->assertSame('MODEL', $logs[1]->method);
    }

    public function test_model_changes_inherit_request_metadata_for_correlation(): void
    {
        $user = User::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.27'])
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/128.0',
                'Referer' => 'https://siarsip.test/profile?private=value',
            ])
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Updated Test User',
                'email' => $user->email,
            ])
            ->assertRedirect(route('profile.edit'));

        $auditLog = AuditLog::query()->where('action', 'user.updated')->firstOrFail();

        $this->assertSame('198.51.100.27', $auditLog->ip_address);
        $this->assertSame('Mozilla/5.0 (X11; Linux x86_64) Firefox/128.0', $auditLog->user_agent);
        $this->assertSame('Mozilla Firefox', $auditLog->browser);
        $this->assertSame('Linux', $auditLog->platform);
        $this->assertSame('siarsip.test', $auditLog->referrer_host);
        $this->assertNotEmpty($auditLog->request_id);
    }

    public function test_user_with_view_permission_can_search_and_view_activity_logs(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate([
            'name' => 'view_audit_logs',
            'guard_name' => 'web',
        ]));

        AuditLog::query()->create([
            'actor_name' => 'Sample Operator',
            'action' => 'upload.approve',
            'method' => 'POST',
            'status_code' => 302,
            'subject_type' => 'pending_upload',
            'subject_id' => '7',
            'changed_fields' => ['status'],
            'request_id' => 'e2735869-84d4-47b2-9777-08ea1a0bd560',
            'ip_address' => '203.0.113.15',
            'user_agent' => 'Example Browser Agent',
            'browser' => 'Example Browser',
            'browser_version' => '1.2.3',
            'platform' => 'Example OS',
            'platform_version' => '4.5',
            'device_type' => 'Desktop',
            'referrer_host' => 'siarsip.test',
            'created_at' => now()->subMinute(),
        ]);

        $this->actingAs($user)
            ->get(route('audit-logs.index', ['search' => 'Sample Operator']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/AuditLogs/Index')
                ->where('totalCount', 2)
                ->where('logs.total', 1)
                ->where('logs.data.0.actor_name', 'Sample Operator')
                ->where('logs.data.0.action', 'upload.approve')
                ->where('logs.data.0.method', 'POST')
                ->where('logs.data.0.status_code', 302)
                ->where('logs.data.0.subject_type', 'pending_upload')
                ->where('logs.data.0.subject_id', '7')
                ->where('logs.data.0.changed_fields', ['status'])
                ->where('logs.data.0.request_id', 'e2735869-84d4-47b2-9777-08ea1a0bd560')
                ->where('logs.data.0.ip_address', '203.0.113.15')
                ->where('logs.data.0.user_agent', 'Example Browser Agent')
                ->where('logs.data.0.browser', 'Example Browser')
                ->where('logs.data.0.browser_version', '1.2.3')
                ->where('logs.data.0.platform', 'Example OS')
                ->where('logs.data.0.platform_version', '4.5')
                ->where('logs.data.0.device_type', 'Desktop')
                ->where('logs.data.0.referrer_host', 'siarsip.test')
                ->where('filters.search', 'Sample Operator'));
    }

    public function test_audit_log_numbering_starts_at_one_for_the_oldest_activity(): void
    {
        $user = $this->createAuditLogsForNumbering();

        $this->actingAs($user)
            ->get(route('audit-logs.index', ['page' => 2, 'search' => 'Numbering Activity']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('logs.total', 21)
                ->where('logs.data.0.number', 1)
                ->where('logs.data.0.actor_name', 'Numbering Activity 20'));
    }

    public function test_newest_audit_log_number_is_the_total_number_of_matching_activities(): void
    {
        $user = $this->createAuditLogsForNumbering();

        $this->actingAs($user)
            ->get(route('audit-logs.index', ['search' => 'Numbering Activity']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('logs.total', 21)
                ->where('logs.data.0.number', 21)
                ->where('logs.data.0.actor_name', 'Numbering Activity 0'));
    }

    public function test_audit_log_page_is_forbidden_without_view_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('audit-logs.index'))
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'audit-logs.index',
            'status_code' => 403,
        ]);
    }

    public function test_audit_log_page_requires_authentication(): void
    {
        $this->get(route('audit-logs.index'))
            ->assertRedirect(route('login'));
    }

    public function test_account_deletion_keeps_the_actor_name_in_the_audit_trail(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'actor_name' => $user->name,
            'action' => 'user.deleted',
            'method' => 'MODEL',
            'subject_type' => 'user',
            'subject_id' => (string) $user->id,
        ]);
    }

    public function test_dashboard_shares_audit_log_permission_for_menu_visibility(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate([
            'name' => 'view_audit_logs',
            'guard_name' => 'web',
        ]));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.canViewAuditLogs', true));
    }

    private function createAuditLogsForNumbering(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate([
            'name' => 'view_audit_logs',
            'guard_name' => 'web',
        ]));

        foreach (range(0, 20) as $index) {
            AuditLog::query()->create([
                'actor_name' => "Numbering Activity {$index}",
                'action' => 'test.activity',
                'method' => 'POST',
                'status_code' => 200,
                'created_at' => now()->subMinutes($index),
            ]);
        }

        return $user;
    }
}
