<?php

namespace Tests\Feature;

use App\Enums\ActivityType;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    public function test_admins_see_all_users(): void
    {
        User::factory()->create(['name' => 'John Doe', 'approved_at' => null]);

        $this->signIn()->get('/settings/users')->assertSeeInOrder(['Jane Doe', 'Deactivate', 'John Doe', 'Pending', 'Approve']);
    }

    public function test_a_recent_login_is_required(): void
    {
        $user = User::factory()->create();
        $this->signIn();
        $this->travel(16)->minutes();

        $this->post("/settings/users/$user->id/role", ['role' => 'admin'])->assertRedirect('/admin/confirm-login');
        $this->assertSame(Role::Reader, $user->refresh()->role);
    }

    public function test_the_role_can_be_changed_and_is_logged(): void
    {
        $user = User::factory()->create(['name' => 'John Doe']);

        $this->signIn()->post("/settings/users/$user->id/role", ['role' => 'developer'])->assertRedirect('/settings/users')->assertSessionHas('success');

        $this->assertSame(Role::Developer, $user->refresh()->role);
        $log = ActivityLog::sole();
        $this->assertSame(ActivityType::RoleChanged, $log->type);
        $this->assertSame('The role of John Doe was changed from reader to developer', $log->message);
        $this->assertSame('Jane Doe', $log->user->name);
        $this->assertSame(['affected_user_id' => $user->id, 'from' => 'reader', 'to' => 'developer'], $log->context);
    }

    public function test_unchanged_and_invalid_roles_are_not_saved(): void
    {
        $user = User::factory()->create();

        $this->signIn()->post("/settings/users/$user->id/role", ['role' => 'reader']);
        $this->post("/settings/users/$user->id/role", ['role' => 'root'])->assertSessionHasErrors('role');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_the_last_admin_can_not_be_removed(): void
    {
        $this->signIn();
        $admin = User::sole();
        User::factory()->create(['email' => 'inactive@example.com'])->forceFill(['role' => 'admin', 'deactivated_at' => now()])->save();

        $this->post("/settings/users/$admin->id/role", ['role' => 'reader'])->assertSessionHasErrors('user');
        $this->post("/settings/users/$admin->id/deactivate")->assertSessionHasErrors('user');
        $this->artisan('user:role', ['email' => $admin->email, 'role' => 'reader'])->assertFailed();

        $this->assertTrue($admin->refresh()->isActive() && $admin->hasRole(Role::Admin));
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_an_admin_can_step_down_if_there_is_another_one(): void
    {
        User::factory()->create()->forceFill(['role' => 'admin'])->save();
        $this->signIn();
        $admin = User::firstWhere('email', 'jane@example.com');

        $this->post("/settings/users/$admin->id/role", ['role' => 'reader'])->assertSessionHasNoErrors();

        $this->assertSame(Role::Reader, $admin->refresh()->role);
        $this->actingAs($admin)->get('/settings/users')->assertForbidden();
    }

    public function test_deactivated_users_lose_access_immediately(): void
    {
        $user = User::factory()->create(['email' => 'john@example.com', 'name' => 'John Doe']);

        $this->signIn()->post("/settings/users/$user->id/deactivate");
        $this->assertDatabaseHas('activity_logs', ['type' => 'user_deactivated', 'message' => 'John Doe was deactivated']);
        $this->signIn('john@example.com')->get('/')->assertForbidden()->assertSee('Your account has been deactivated.');

        $this->signIn()->post("/settings/users/$user->id/activate");
        $this->assertDatabaseHas('activity_logs', ['type' => 'user_activated']);
        $this->signIn('john@example.com')->get('/')->assertOk();
    }

    public function test_pending_users_can_be_approved(): void
    {
        $user = User::factory()->create(['approved_at' => null]);

        $this->signIn()->post("/settings/users/$user->id/activate");

        $this->assertTrue($user->refresh()->isActive());
    }
}
