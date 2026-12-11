<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_table_search_role_filter_and_pagination_apply_together(): void
    {
        $admin = User::factory()->create(['name' => 'Table Administrator']);
        $admin->assignRole(Role::create(['name' => 'Admin', 'guard_name' => 'web']));
        $reviewerRole = Role::create(['name' => 'Reviewer', 'guard_name' => 'web']);

        for ($index = 1; $index <= 11; $index++) {
            $user = User::factory()->create([
                'name' => "Searchable Person {$index}",
                'email' => "searchable-{$index}@example.test",
            ]);
            $user->assignRole($reviewerRole);
        }

        $this->actingAs($admin)
            ->get(route('users.index', [
                'search' => 'Searchable',
                'role' => 'Reviewer',
                'page' => 2,
            ]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Users/Index')
                ->where('users.total', 11)
                ->where('users.current_page', 2)
                ->has('users.data', 1)
                ->where('users.data.0.roles.0', 'Reviewer')
                ->where('filters.search', 'Searchable')
                ->where('filters.role', 'Reviewer'));
    }

    public function test_user_search_does_not_turn_sql_like_input_into_a_broad_match(): void
    {
        $admin = User::factory()->create(['name' => 'Table Administrator']);
        $admin->assignRole(Role::create(['name' => 'Admin', 'guard_name' => 'web']));
        User::factory()->create(['name' => 'Regular User']);

        $this->actingAs($admin)
            ->get(route('users.index', ['search' => "' OR 1=1 --"]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 0)
                ->has('users.data', 0));
    }

    public function test_user_table_rejects_an_unknown_role_filter(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'Admin', 'guard_name' => 'web']));

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => 'not-a-real-role']))
            ->assertSessionHasErrors('role');
    }
}
