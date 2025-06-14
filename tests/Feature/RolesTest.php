<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Enums\Role;
use App\Models\Execution;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RolesTest extends TestCase
{
    private const ALL = [Role::Admin, Role::Developer, Role::Reader];

    private const DEPLOY = [Role::Admin, Role::Developer];

    private const ADMIN = [Role::Admin];

    /**
     * Every route that requires a login and the roles that may use it.
     *
     * @return array<string, array{string, string, Role[]}>
     */
    public static function routes(): array
    {
        return [
            'login.confirm' => ['GET', '/login/confirm', self::ALL],
            'index' => ['GET', '/', self::ALL],
            'commits' => ['GET', '/commits', self::ALL],
            'activity' => ['GET', '/activity', self::ALL],
            'activity.index' => ['GET', '/activity/log', self::ALL],
            'activity.export' => ['GET', '/activity/log/export', self::DEPLOY],
            'history' => ['GET', '/history', self::ALL],
            'history.show' => ['GET', '/history/{execution}', self::ALL],
            'history.output' => ['GET', '/history/{execution}/output', self::ALL],
            'deploy' => ['POST', '/', self::DEPLOY],
            'webhooks.index' => ['GET', '/settings/webhooks', self::ADMIN],
            'webhooks.create' => ['GET', '/settings/webhooks/create', self::ADMIN],
            'webhooks.store' => ['POST', '/settings/webhooks', self::ADMIN],
            'webhooks.show' => ['GET', '/settings/webhooks/{webhook}', self::ADMIN],
            'webhooks.secret' => ['POST', '/settings/webhooks/{webhook}/secret', self::ADMIN],
            'webhooks.toggle' => ['POST', '/settings/webhooks/{webhook}/toggle', self::ADMIN],
            'users.index' => ['GET', '/settings/users', self::ADMIN],
            'users.role' => ['POST', '/settings/users/{user}/role', self::ADMIN],
            'users.activate' => ['POST', '/settings/users/{user}/activate', self::ADMIN],
            'users.deactivate' => ['POST', '/settings/users/{user}/deactivate', self::ADMIN],
            'webhooks.destroy' => ['DELETE', '/settings/webhooks/{webhook}', self::ADMIN],
        ];
    }

    /**
     * @param  Role[]  $allowed
     */
    #[DataProvider('routes')]
    public function test_only_the_allowed_roles_can_use_the_route(string $method, string $url, array $allowed): void
    {
        foreach (self::ALL as $role) {
            $webhook = Webhook::factory()->create();
            $user = User::factory()->create();
            $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
            $response = $this->signIn(role: $role)->call($method, strtr($url, ['{webhook}' => $webhook->id, '{user}' => $user->id, '{execution}' => $execution->id]));

            in_array($role, $allowed, true) ? $this->assertContains($response->getStatusCode(), [200, 302], $role->value) : $response->assertForbidden();
        }
    }

    public function test_every_route_with_a_login_is_covered(): void
    {
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('auth', $route->gatherMiddleware(), true))
            ->map(fn (Route $route) => $route->getName());

        $this->assertSame([], $routes->diff(array_keys(self::routes()))->values()->all());
    }

    public function test_readers_can_not_execute_actions(): void
    {
        $this->expectNoScript();

        $this->signIn(role: Role::Reader)->post('/', ['environment' => 'staging'])->assertForbidden();
        $this->assertDatabaseCount('executions', 0);
    }

    public function test_developers_can_execute_actions(): void
    {
        $this->expectScript('deploy.sh staging');

        $this->signIn(role: Role::Developer)->post('/', ['environment' => 'staging'])->assertSessionHas('success');
    }

    public function test_the_start_page_only_shows_permitted_actions(): void
    {
        $this->signIn(role: Role::Reader)->get('/')->assertSee('CommitList')->assertDontSee('ActionList')->assertDontSee('name="environment"', false)->assertDontSee('/settings/webhooks');
        $this->signIn(role: Role::Developer)->get('/')->assertSee('ActionList')->assertDontSee('/settings/webhooks');
        $this->signIn(role: Role::Admin)->get('/')->assertSee('ActionList')->assertSee('/settings/webhooks');
    }

    public function test_the_role_can_be_changed_on_the_command_line(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $this->assertSame(Role::Reader, $user->refresh()->role);

        $this->artisan('user:role', ['email' => 'Jane@example.com', 'role' => 'admin'])->assertSuccessful();
        $this->assertSame(Role::Admin, $user->refresh()->role);

        $this->artisan('user:role', ['email' => 'jane@example.com', 'role' => 'root'])->assertFailed();
        $this->artisan('user:role', ['email' => 'john@example.com', 'role' => 'admin'])->assertFailed();
        $this->assertSame(Role::Admin, $user->refresh()->role);
    }

    public function test_the_role_can_not_be_mass_assigned(): void
    {
        $this->assertSame(Role::Reader, (new User(['name' => 'Jane', 'role' => 'admin']))->role);
    }

    public function test_existing_users_become_admins(): void
    {
        $migration = require database_path('migrations/2025_04_12_000000_add_role_to_users_table.php');
        $user = User::factory()->create();
        $migration->down();
        $migration->up();

        $this->assertSame(Role::Admin, $user->refresh()->role);
        $this->assertSame(Role::Reader, User::factory()->create()->refresh()->role);
    }
}
