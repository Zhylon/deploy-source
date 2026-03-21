<?php

namespace Tests\Feature\Filament;

use App\Enums\ActivityType;
use App\Enums\Role;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $data
     * @return Testable<ListUsers>
     */
    private function callUserAction(string $name, User $user, array $data = []): Testable
    {
        return Livewire::test(ListUsers::class)->callAction(TestAction::make($name)->table($user), $data);
    }

    public function test_admins_see_all_users(): void
    {
        User::factory()->create(['name' => 'John Doe', 'approved_at' => null]);

        $this->signIn()->get('/admin/users')->assertSeeInOrder(['Jane Doe', 'Active', 'Deactivate', 'John Doe', 'Pending', 'Approve']);
    }

    public function test_a_recent_login_is_required(): void
    {
        $this->signIn();
        $this->travel(16)->minutes();

        $this->get('/admin/users')->assertRedirect('/admin/confirm-login');
    }

    public function test_only_admins_manage_users(): void
    {
        foreach ([Role::Developer, Role::Reader] as $role) {
            $this->signIn(role: $role)->get('/admin/users')->assertForbidden();
            Livewire::test(ListUsers::class)->assertForbidden();
        }
    }

    public function test_the_role_can_be_changed_and_is_logged(): void
    {
        $user = User::factory()->create(['name' => 'John Doe']);

        $this->signIn()->callUserAction('role', $user, ['role' => Role::Developer]);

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

        $this->signIn()->callUserAction('role', $user, ['role' => Role::Reader]);
        $this->callUserAction('role', $user, ['role' => 'root'])->assertHasFormErrors(['role']);

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_the_last_admin_can_not_be_removed(): void
    {
        $this->signIn();
        $admin = User::sole();
        User::factory()->create(['email' => 'inactive@example.com'])->forceFill(['role' => 'admin', 'deactivated_at' => now()])->save();

        $this->callUserAction('role', $admin, ['role' => Role::Reader])->assertNotified('The last admin can not be removed.');
        $this->callUserAction('deactivate', $admin)->assertNotified('The last admin can not be removed.');
        $this->artisan('user:role', ['email' => $admin->email, 'role' => 'reader'])->assertFailed();

        $this->assertTrue($admin->refresh()->isActive() && $admin->hasRole(Role::Admin));
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_an_admin_can_step_down_if_there_is_another_one(): void
    {
        User::factory()->create()->forceFill(['role' => 'admin'])->save();
        $this->signIn();
        $admin = User::firstWhere('email', 'jane@example.com');

        $this->callUserAction('role', $admin, ['role' => Role::Reader])->assertRedirect('/admin');

        $this->assertSame(Role::Reader, $admin->refresh()->role);
        $this->actingAs($admin)->get('/admin/users')->assertForbidden();
    }

    public function test_deactivated_users_lose_access_immediately(): void
    {
        $user = User::factory()->create(['email' => 'john@example.com', 'name' => 'John Doe']);

        $this->signIn()->callUserAction('deactivate', $user);
        $this->assertDatabaseHas('activity_logs', ['type' => 'user_deactivated', 'message' => 'John Doe was deactivated']);
        $this->signIn('john@example.com')->get('/admin')->assertForbidden()->assertSee('Your account has been deactivated.');

        $this->signIn()->callUserAction('activate', $user);
        $this->assertDatabaseHas('activity_logs', ['type' => 'user_activated']);
        $this->signIn('john@example.com')->get('/admin')->assertOk();
    }

    public function test_pending_users_can_be_approved(): void
    {
        $user = User::factory()->create(['approved_at' => null]);

        $this->signIn()->callUserAction('activate', $user);

        $this->assertTrue($user->refresh()->isActive());
    }
}
