<?php

namespace Tests\Feature\Filament;

use App\Enums\Role;
use App\Enums\ScriptRoles;
use App\Enums\ScriptType;
use App\Filament\Resources\Scripts\Pages\CreateScript;
use App\Filament\Resources\Scripts\Pages\EditScript;
use App\Filament\Resources\Scripts\Pages\ListScripts;
use App\Models\ActivityLog;
use App\Models\Script;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\TestCase;

class ScriptResourceTest extends TestCase
{
    protected bool $createScripts = false;

    public function test_only_admins_manage_scripts(): void
    {
        $script = Script::factory()->create();

        foreach (['/admin/scripts', '/admin/scripts/create', "/admin/scripts/$script->id/edit"] as $url) {
            $this->signIn(role: Role::Admin)->get($url)->assertOk();
            $this->signIn(role: Role::Developer)->get($url)->assertForbidden();
            $this->signIn(role: Role::Reader)->get($url)->assertForbidden();
        }

        Livewire::test(CreateScript::class)->assertForbidden();
        Livewire::test(ListScripts::class)->assertForbidden();
    }

    public function test_developers_do_not_see_the_menu_item(): void
    {
        $this->signIn(role: Role::Developer)->get('/admin')->assertOk()->assertDontSee('/admin/scripts');
    }

    public function test_a_recent_login_is_required(): void
    {
        $this->signIn();
        $this->travel(16)->minutes();

        $this->get('/admin/scripts')->assertRedirect('/admin/confirm-login')->assertSessionHas('url.intended', url('/admin/scripts'));
    }

    public function test_a_script_can_be_created_and_is_logged(): void
    {
        $this->signIn();
        Script::factory()->create(['sort_order' => 4]);

        Livewire::test(CreateScript::class)
            ->fillForm([
                'label' => 'Staging', 'name' => 'staging', 'type' => ScriptType::Execute, 'command' => '/srv/deploy.sh "my app"',
                'allowed_roles' => ScriptRoles::AdminAndDeveloper, 'allowed_weekdays' => [1, 2], 'requires_confirmation' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/scripts');

        $script = Script::firstWhere('name', 'staging');
        $this->assertSame([ScriptRoles::AdminAndDeveloper, true, true, 5], [$script->allowed_roles, $script->requires_confirmation, $script->is_active, $script->sort_order]);
        $this->assertSame([1, 2], array_map(intval(...), $script->allowed_weekdays));

        $log = ActivityLog::latest('id')->first();
        $this->assertSame(['The script "Staging" was created', 'Jane Doe'], [$log->message, $log->user->name]);
        $this->assertSame(['old' => null, 'new' => '/srv/deploy.sh "my app"'], $log->context['changes']['command']);
    }

    public function test_the_input_is_validated(): void
    {
        $this->signIn();
        Script::factory()->create(['name' => 'staging']);

        Livewire::test(CreateScript::class)
            ->fillForm(['label' => '', 'name' => 'staging', 'type' => ScriptType::Execute, 'command' => 'deploy.sh "', 'allowed_weekdays' => []])
            ->call('create')
            ->assertHasFormErrors(['label', 'name', 'command', 'allowed_weekdays']);

        Livewire::test(CreateScript::class)
            ->fillForm(['label' => 'Flag', 'name' => 'flag', 'type' => ScriptType::Flag, 'flag_path' => 'relative'])
            ->call('create')
            ->assertHasFormErrors(['flag_path']);
    }

    public function test_changes_are_logged_with_the_old_and_new_value(): void
    {
        $this->signIn();
        $script = Script::factory()->create(['label' => 'Staging', 'command' => 'old.sh']);

        Livewire::test(EditScript::class, ['record' => $script->id])->fillForm(['command' => 'new.sh'])->call('save')->assertHasNoFormErrors();

        $log = ActivityLog::latest('id')->first();
        $this->assertSame('The script "Staging" was updated', $log->message);
        $this->assertSame(['command' => ['old' => 'old.sh', 'new' => 'new.sh']], $log->context['changes']);
    }

    public function test_deleted_scripts_can_be_restored(): void
    {
        $this->signIn();
        $script = Script::factory()->create(['label' => 'Staging']);

        Livewire::test(ListScripts::class)->callAction(TestAction::make('delete')->table($script))->assertCanNotSeeTableRecords([$script]);
        $this->assertSoftDeleted($script);

        Livewire::test(ListScripts::class)->filterTable('trashed', true)->callAction(TestAction::make('restore')->table($script));
        $this->assertNotSoftDeleted($script);

        $this->assertSame(['script_deleted', 'script_restored'], ActivityLog::orderBy('id')->pluck('type')->map->value->slice(1)->values()->all());
    }

    public function test_the_order_can_be_changed(): void
    {
        $this->signIn();
        [$first, $second] = Script::factory()->count(2)->sequence(['sort_order' => 1], ['sort_order' => 2])->create();

        Livewire::test(ListScripts::class)->call('reorderTable', [$second->id, $first->id]);

        $this->assertSame([$second->id, $first->id], Script::orderBy('sort_order')->pluck('id')->all());
        $this->assertDatabaseHas('activity_logs', ['type' => 'scripts_reordered', 'user_id' => auth()->id()]);
    }
}
