<?php

namespace Tests\Feature\Login;

use Tests\TestCase;

class SessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['deployment.critical_actions' => 'production, database']);
    }

    public function test_the_session_ends_after_the_maximum_lifetime(): void
    {
        config(['login.session_max_lifetime' => 60]);
        $this->signIn();

        $this->travel(59)->minutes();
        $this->get('/')->assertOk();

        $this->travel(2)->minutes();
        $this->get('/')->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_the_maximum_lifetime_can_be_disabled(): void
    {
        config(['login.session_max_lifetime' => 0]);
        $this->signIn();

        $this->travel(1)->year();

        $this->get('/')->assertOk();
    }

    public function test_sessions_without_a_login_time_are_ended(): void
    {
        $this->signIn()->withSession(['login.at' => null])->get('/')->assertRedirect('/login');
    }

    public function test_critical_actions_require_a_recent_login(): void
    {
        $this->expectNoScript();
        $this->signIn();
        $this->travel(16)->minutes();

        $this->post('/', ['environment' => 'production'])->assertRedirect('/login/confirm')
            ->assertSessionHas('url.intended', url('/?environment=production'));
        $this->get('/login/confirm')->assertOk()->assertSee('login/redirect/bitbucket?confirm=1');
    }

    public function test_critical_actions_are_executed_after_a_recent_login(): void
    {
        $this->expectScript('deploy.sh https://example.com');
        $this->signIn();
        $this->travel(14)->minutes();

        $this->post('/', ['environment' => 'production'])->assertRedirect('/')->assertSessionHas('success');
    }

    public function test_other_actions_do_not_require_a_recent_login(): void
    {
        $this->expectScript('deploy.sh staging');
        $this->signIn();
        $this->travel(16)->minutes();

        $this->post('/', ['environment' => 'staging'])->assertSessionHas('success');
    }

    public function test_the_confirmation_needs_an_enabled_provider(): void
    {
        config(['login.providers.bitbucket.enabled' => false]);

        $this->signIn()->get('/login/confirm')->assertRedirect('/login');
    }
}
