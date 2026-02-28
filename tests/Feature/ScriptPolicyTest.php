<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Script;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScriptPolicyTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_a_script_can_only_be_executed_if_everything_is_allowed(Role $role, string $allowedRoles, string $date, bool $active, ?string $reason): void
    {
        Carbon::setTestNow($date);
        $script = Script::factory()->create(['allowed_roles' => $allowedRoles, 'allowed_weekdays' => [1, 2, 3, 4], 'is_active' => $active]);

        $response = Gate::forUser(User::factory()->make()->forceFill(['role' => $role]))->inspect('execute', $script);

        $this->assertSame([$reason === null, $reason], [$response->allowed(), $response->message()]);
    }

    /**
     * @return array<string, array{Role, string, string, bool, ?string}>
     */
    public static function cases(): array
    {
        $cases = [];
        $days = ['2026-03-02' => null, '2026-03-05' => null, '2026-03-06' => 'Locked on Fridays', '2026-03-08' => 'Locked on Sundays'];

        foreach (Role::cases() as $role) {
            foreach (['admin', 'admin+developer'] as $allowed) {
                foreach ($days as $date => $locked) {
                    foreach ([true, false] as $active) {
                        $hasRole = in_array($role->value, explode('+', $allowed), true);
                        $reason = $hasRole ? ($active ? $locked : 'Disabled') : 'Your role may not execute this script';
                        $cases["$role->value, $allowed, $date, ".($active ? 'active' : 'inactive')] = [$role, $allowed, "$date 12:00:00", $active, $reason];
                    }
                }
            }
        }

        return $cases;
    }

    public function test_the_timezone_of_the_application_is_used(): void
    {
        $script = Script::factory()->create(['allowed_weekdays' => [5]]);
        $admin = User::factory()->make()->forceFill(['role' => Role::Admin]);

        // It is already Friday in Berlin.
        Carbon::setTestNow(Carbon::parse('2026-03-05 23:30:00', 'UTC'));
        $this->assertFalse($admin->can('execute', $script));

        config(['app.timezone' => 'Europe/Berlin']);
        $this->assertTrue($admin->can('execute', $script));
    }

    public function test_deleted_scripts_can_not_be_executed(): void
    {
        $script = Script::factory()->create();
        $script->delete();

        $this->assertFalse(User::factory()->make()->forceFill(['role' => Role::Admin])->can('execute', $script));
    }
}
