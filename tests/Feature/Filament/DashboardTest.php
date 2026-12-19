<?php

namespace Tests\Feature\Filament;

use App\Enums\ActivityType;
use App\Enums\ExecutionStatus;
use App\Enums\Role;
use App\Filament\Widgets\LatestCommits;
use App\Filament\Widgets\RecentActivity;
use App\Filament\Widgets\ScriptStatus;
use App\Models\ActivityLog;
use App\Models\Execution;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    private function fakeCommits(): void
    {
        $commit = fn (string $hash, string $message, int $parents): array => [
            'hash' => $hash, 'message' => $message, 'date' => '2022-04-01T10:00:00+00:00', 'parents' => array_fill(0, $parents, []),
            'author' => ['raw' => 'Jane'], 'links' => ['html' => ['href' => "https://bitbucket.org/commit/$hash"]],
        ];
        $this->fakeHttp([
            'api.bitbucket.org/*page=1' => Http::response(['values' => [$commit('abc1234def', "Fix <b>it</b>\n", 1), $commit('bcd2345efa', 'Previous', 2)]]),
            'api.bitbucket.org/*page=2' => Http::response(['values' => [$commit('cde3456fab', 'Oldest', 1)]]),
            'example.com/version' => Http::response(['commit' => 'abc1234']),
        ]);
        config([
            'deployment.remote_version_url' => 'https://example.com/version',
            'deployment.repository.username' => 'zhylon',
            'deployment.repository.reponame' => 'deploy-source',
        ]);
    }

    public function test_every_role_sees_the_dashboard(): void
    {
        foreach (Role::cases() as $role) {
            $this->signIn(role: $role)->get('/admin')->assertOk()
                ->assertSeeLivewire(ScriptStatus::class)
                ->assertSeeLivewire(RecentActivity::class)
                ->assertDontSeeLivewire(LatestCommits::class);
        }
    }

    public function test_the_commits_are_only_shown_for_a_configured_repository(): void
    {
        $this->fakeCommits();

        $this->signIn()->get('/admin')->assertSeeLivewire(LatestCommits::class);
    }

    public function test_the_latest_commits_are_listed(): void
    {
        $this->fakeCommits();
        $this->signIn();

        Livewire::test(LatestCommits::class)
            ->assertSeeInOrder(['abc1234', 'Fix <b>it</b>', 'Jane', '2022-04-01 10:00:00', 'deployed', 'bcd2345', 'Previous'])
            ->assertDontSee('<b>it</b>', false)
            ->assertSee('https://bitbucket.org/commit/abc1234def')
            ->assertActionDisabled(TestAction::make('newer')->table())
            ->callAction(TestAction::make('older')->table())
            ->assertSee('Oldest')->assertDontSee('Previous')
            ->callAction(TestAction::make('newer')->table())
            ->assertSee('Previous')->assertDontSee('Oldest');

        // Objects would not be restored from the cache.
        $this->assertSame('abc1234def', Cache::get('commits1')[0]['hash']);
    }

    public function test_a_failed_request_does_not_break_the_dashboard(): void
    {
        $this->fakeCommits();
        $this->fakeHttp(['api.bitbucket.org/*' => Http::failedConnection()]);
        $this->signIn();

        Livewire::test(LatestCommits::class)->assertOk()->assertSee('There are no commits to show.');
    }

    public function test_the_recent_activity_is_listed(): void
    {
        $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
        foreach (range(1, 12) as $number) {
            ActivityLog::create(['type' => ActivityType::Login, 'message' => "Entry-$number.", 'context' => $number === 12 ? ['execution_id' => $execution->id] : []]);
        }
        $this->signIn(role: Role::Reader);

        Livewire::test(RecentActivity::class)
            ->assertSeeInOrder(['Entry-12.', 'Entry-11.', 'Entry-3.'])
            ->assertDontSee('Entry-2.')
            ->assertSee("/admin/history/$execution->id");
    }
}
