<?php

namespace Tests\Feature\Filament;

use App\Enums\ActivityType;
use App\Enums\Role;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ActivityLogResourceTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'John Doe']);
        $this->log(ActivityType::ActionStarted, 'Production started', '2025-06-01 23:59:59', ['action' => 'production'], $this->user);
        $this->log(ActivityType::ActionFinished, 'Staging finished', '2025-06-02 00:00:00', ['action' => 'staging']);
        $this->log(ActivityType::Login, '=HYPERLINK("x")', '2025-06-03 12:00:00', ['ip' => '127.0.0.1']);
        $this->travelTo('2025-06-10');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function log(ActivityType $type, string $message, string $date, array $context = [], ?User $user = null): void
    {
        ActivityLog::forceCreate(['type' => $type, 'message' => $message, 'created_at' => $date, 'context' => $context, 'user_id' => $user?->id]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  string[]  $expected
     */
    #[DataProvider('filters')]
    public function test_the_log_can_be_filtered(array $filters, string $search, array $expected): void
    {
        if (($filters['user_id'] ?? null) === 'John') {
            $filters['user_id'] = $this->user->id;
        }

        $this->signIn();
        $page = Livewire::test(ListActivityLogs::class)->searchTable($search);
        foreach ($filters as $name => $value) {
            $page->filterTable($name, $value);
        }

        $this->assertSame($expected, $page->instance()->getTableRecords()->pluck('message')->all());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string[]}>
     */
    public static function filters(): array
    {
        return [
            'none' => [[], '', ['=HYPERLINK("x")', 'Staging finished', 'Production started']],
            'type' => [['type' => 'login'], '', ['=HYPERLINK("x")']],
            'user' => [['user_id' => 'John'], '', ['Production started']],
            'action' => [['action' => 'staging'], '', ['Staging finished']],
            'from' => [['date' => ['from' => '2025-06-02']], '', ['=HYPERLINK("x")', 'Staging finished']],
            'to' => [['date' => ['to' => '2025-06-01']], '', ['Production started']],
            'search' => [[], 'STAGING', ['Staging finished']],
            'combined' => [['type' => 'login'], 'staging', []],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<int, string|null>>
     */
    private function export(array $filters = []): array
    {
        $page = Livewire::test(ListActivityLogs::class);
        foreach ($filters as $name => $value) {
            $page->filterTable($name, $value);
        }
        $page->callAction('export')->assertFileDownloaded('activity-2025-06-10.csv');
        $content = base64_decode($page->effects['download']['content']);

        return array_map(fn ($line): array => str_getcsv($line, escape: ''), explode("\n", trim($content)));
    }

    public function test_the_filtered_log_can_be_exported(): void
    {
        $this->signIn(role: Role::Developer);
        $rows = $this->export();

        $this->assertSame(['Date', 'Type', 'Message', 'User', 'Details'], $rows[0]);
        $this->assertSame('\'=HYPERLINK("x")', $rows[1][2]);
        $this->assertSame(['2025-06-01T23:59:59+00:00', 'action_started', 'Production started', 'John Doe', '{"action":"production"}'], $rows[3]);
        $this->assertCount(2, $this->export(['type' => 'login']));
    }

    public function test_readers_can_not_export_the_log(): void
    {
        $this->signIn(role: Role::Reader)->get('/admin/activity')->assertOk()->assertDontSee('Export as CSV');
        Livewire::test(ListActivityLogs::class)->assertActionHidden('export');
    }

    public function test_only_admins_see_the_commands_of_scripts(): void
    {
        $this->log(ActivityType::ScriptUpdated, 'Changed', '2025-06-05', ['action' => 'staging', 'changes' => ['command' => ['old' => 'old.sh', 'new' => 'new.sh']]]);
        $log = ActivityLog::firstWhere('message', 'Changed');

        $this->signIn(role: Role::Admin);
        Livewire::test(ListActivityLogs::class)->mountAction(TestAction::make('view')->table($log))->assertMountedActionModalSee('old.sh → new.sh');
        $this->assertStringContainsString('new.sh', (string) $this->export()[1][4]);

        $this->signIn(role: Role::Developer);
        Livewire::test(ListActivityLogs::class)->mountAction(TestAction::make('view')->table($log))->assertMountedActionModalSee('staging')->assertMountedActionModalDontSee('new.sh');
        $this->assertSame('{"action":"staging"}', $this->export()[1][4]);
    }

    public function test_old_entries_are_pruned(): void
    {
        config(['deployment.activity_log_retention_days' => 0]);
        $this->artisan('model:prune', ['--model' => [ActivityLog::class]]);
        $this->assertDatabaseCount('activity_logs', 3);

        config(['deployment.activity_log_retention_days' => 8]);
        $this->artisan('model:prune', ['--model' => [ActivityLog::class]]);
        $this->assertSame(['Staging finished', '=HYPERLINK("x")'], ActivityLog::orderBy('id')->pluck('message')->all());
    }

    public function test_pruning_is_scheduled(): void
    {
        $this->assertTrue(collect(app(Schedule::class)->events())->contains(fn (Event $event): bool => str_contains((string) $event->command, 'model:prune')));
    }
}
