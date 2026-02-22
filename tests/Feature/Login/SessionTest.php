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
        $this->get('/')->assertRedirect('/admin/login')->assertSessionHasErrors('login');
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
        $this->signIn()->withSession(['login.at' => null])->get('/')->assertRedirect('/admin/login');
    }

    public function test_critical_actions_require_a_recent_login(): void
    {
        $this->expectNoScript();
        $this->signIn();
        $this->travel(16)->minutes();

        $this->post('/', ['environment' => 'production'])->assertRedirect('/admin/confirm-login')
            ->assertSessionHas('url.intended', url('/?environment=production'));
        $this->get('/admin/confirm-login')->assertOk()->assertSee('login/redirect/bitbucket?confirm=1');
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

    public function test_another_provider_can_be_used_for_the_confirmation(): void
    {
        config(['login.providers.bitbucket.enabled' => false, 'login.providers.github.enabled' => true]);

        $this->signIn()->get('/admin/confirm-login')->assertOk()->assertSee('login/redirect/github?confirm=1')->assertDontSee('login/redirect/bitbucket');
    }

    public function test_the_reason_is_shown_on_the_login_page(): void
    {
        $this->signIn();
        $this->travel(1)->day();

        $this->followingRedirects()->get('/')->assertOk()->assertSee('Your session has expired.')->assertSee('Sign in with Bitbucket');
    }

    public function test_signed_in_users_skip_the_login_page(): void
    {
        $this->signIn()->get('/admin/login')->assertRedirect('/admin');
    }

    public function test_the_previous_login_url_still_works(): void
    {
        $this->get('/login')->assertRedirect('/admin/login');
    }

    public function test_users_can_sign_out_of_the_panel(): void
    {
        $this->signIn()->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
