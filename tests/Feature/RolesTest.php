<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Enums\Role;
use App\Filament\Pages\Deploy;
use App\Models\Execution;
use App\Models\Script;
use App\Models\User;
use App\Models\Webhook;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RolesTest extends TestCase
{
    private const array ALL = [Role::Admin, Role::Developer, Role::Reader];

    private const array DEPLOY = [Role::Admin, Role::Developer];

    private const array ADMIN = [Role::Admin];

    /**
     * Every route that requires a login and the roles that may use it.
     *
     * @return array<string, array{string, string, Role[]}>
     */
    public static function routes(): array
    {
        return [
            'filament.admin.auth.confirm' => ['GET', '/admin/confirm-login', self::ALL],
            'filament.admin.auth.logout' => ['POST', '/admin/logout', self::ALL],
            'filament.admin.pages.dashboard' => ['GET', '/admin', self::ALL],
            'filament.admin.pages.deploy' => ['GET', '/admin/deploy', self::DEPLOY],
            'filament.admin.resources.history.index' => ['GET', '/admin/history', self::ALL],
            'filament.admin.resources.history.view' => ['GET', '/admin/history/{execution}', self::ALL],
            'filament.admin.resources.activity.index' => ['GET', '/admin/activity', self::ALL],
            'filament.admin.resources.scripts.index' => ['GET', '/admin/scripts', self::ADMIN],
            'filament.admin.resources.scripts.create' => ['GET', '/admin/scripts/create', self::ADMIN],
            'filament.admin.resources.scripts.edit' => ['GET', '/admin/scripts/{script}/edit', self::ADMIN],
            'filament.admin.resources.webhooks.index' => ['GET', '/admin/webhooks', self::ADMIN],
            'filament.admin.resources.webhooks.create' => ['GET', '/admin/webhooks/create', self::ADMIN],
            'filament.admin.resources.webhooks.view' => ['GET', '/admin/webhooks/{webhook}', self::ADMIN],
            'filament.admin.resources.webhooks.edit' => ['GET', '/admin/webhooks/{webhook}/edit', self::ADMIN],
            'filament.admin.resources.users.index' => ['GET', '/admin/users', self::ADMIN],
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
            $script = Script::firstOrFail();
            $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
            $response = $this->signIn(role: $role)->call($method, strtr($url, ['{webhook}' => $webhook->id, '{script}' => $script->id, '{execution}' => $execution->id]));

            in_array($role, $allowed, true) ? $this->assertContains($response->getStatusCode(), [200, 302], $role->value) : $response->assertForbidden();
        }
    }

    public function test_every_route_with_a_login_is_covered(): void
    {
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => in_array(Authenticate::class, $route->gatherMiddleware(), true))
            ->map(fn (Route $route) => $route->getName());

        $this->assertSame([], $routes->diff(array_keys(self::routes()))->values()->all());
    }

    public function test_readers_can_not_execute_actions(): void
    {
        $this->expectNoScript();

        $this->signIn(role: Role::Reader)->get('/admin/deploy')->assertForbidden();
        Livewire::test(Deploy::class)->assertForbidden();
        $this->assertDatabaseCount('executions', 0);
    }

    public function test_developers_can_execute_actions(): void
    {
        $this->expectScript('deploy.sh staging');

        $this->signIn(role: Role::Developer)->execute('staging');
        $this->assertDatabaseCount('executions', 1);
    }

    /**
     * @param  string[]  $visible
     * @param  string[]  $hidden
     */
    #[DataProvider('menus')]
    public function test_the_menu_only_contains_permitted_pages(Role $role, array $visible, array $hidden): void
    {
        $response = $this->signIn(role: $role)->get('/admin')->assertOk();

        foreach ($visible as $page) {
            $response->assertSee("/admin/$page");
        }
        foreach ($hidden as $page) {
            $response->assertDontSee("/admin/$page");
        }
    }

    /**
     * @return array<string, array{Role, string[], string[]}>
     */
    public static function menus(): array
    {
        return [
            'reader' => [Role::Reader, ['history', 'activity'], ['deploy', 'scripts', 'webhooks', 'users']],
            'developer' => [Role::Developer, ['deploy', 'history', 'activity'], ['scripts', 'webhooks', 'users']],
            'admin' => [Role::Admin, ['deploy', 'history', 'activity', 'scripts', 'webhooks', 'users'], []],
        ];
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
