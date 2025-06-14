<?php

namespace Tests\Feature;

use App\Enums\ActivityType;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ActivityLogPageTest extends TestCase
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
     * @param  string[]  $expected
     */
    #[DataProvider('filters')]
    public function test_the_log_can_be_filtered(string $query, array $expected): void
    {
        $query = str_replace('{user}', (string) $this->user->id, $query);
        $messages = $this->signIn()->get("/activity/log?$query")->assertOk()->viewData('logs')->pluck('message')->all();

        $this->assertSame($expected, $messages);
    }

    /**
     * @return array<string, array{string, string[]}>
     */
    public static function filters(): array
    {
        return [
            'none' => ['', ['=HYPERLINK("x")', 'Staging finished', 'Production started']],
            'type' => ['type=login', ['=HYPERLINK("x")']],
            'user' => ['user={user}', ['Production started']],
            'action' => ['action=staging', ['Staging finished']],
            'from' => ['from=2025-06-02', ['=HYPERLINK("x")', 'Staging finished']],
            'to' => ['to=2025-06-01', ['Production started']],
            'search' => ['search=STAGING', ['Staging finished']],
            'combined' => ['type=login&search=staging', []],
        ];
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->signIn()->get('/activity/log?type=unknown&from=yesterday')->assertSessionHasErrors(['type', 'from']);
    }

    public function test_the_log_is_paginated_and_keeps_the_filter(): void
    {
        foreach (range(1, 60) as $number) {
            $this->log(ActivityType::Login, "Login $number", '2025-06-05');
        }

        $this->signIn()->get('/activity/log?type=login')->assertSee('Login 60')->assertDontSee('Login 10')->assertSee('type=login&amp;page=2', false);
    }

    public function test_the_filtered_log_can_be_exported(): void
    {
        $response = $this->signIn(role: Role::Developer)->get('/activity/log/export')->assertOk();
        $rows = array_map(fn ($line) => str_getcsv($line, escape: ''), explode("\n", trim($response->streamedContent())));

        $this->assertStringContainsString('activity-2025-06-10.csv', $response->headers->get('Content-Disposition'));
        $this->assertSame(['Date', 'Type', 'Message', 'User', 'Details'], $rows[0]);
        $this->assertSame('\'=HYPERLINK("x")', $rows[1][2]);
        $this->assertSame(['2025-06-01T23:59:59+00:00', 'action_started', 'Production started', 'John Doe', '{"action":"production"}'], $rows[3]);

        $this->assertStringNotContainsString('Production', $this->get('/activity/log/export?type=login')->streamedContent());
    }

    public function test_readers_can_not_export_the_log(): void
    {
        $this->signIn(role: Role::Reader)->get('/activity/log')->assertOk()->assertDontSee('Export as CSV');
        $this->get('/activity/log/export')->assertForbidden();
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
        $this->assertTrue(collect(app(Schedule::class)->events())->contains(fn (Event $event) => str_contains((string) $event->command, 'model:prune')));
    }
}
