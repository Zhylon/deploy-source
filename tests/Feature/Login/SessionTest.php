<?php

namespace Tests\Feature\Login;

use Tests\TestCase;

class SessionTest extends TestCase
{
    public function test_the_session_ends_after_the_maximum_lifetime(): void
    {
        config(['login.session_max_lifetime' => 60]);
        $this->signIn();

        $this->travel(59)->minutes();
        $this->get('/admin')->assertOk();

        $this->travel(2)->minutes();
        $this->get('/admin')->assertRedirect('/admin/login')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_the_maximum_lifetime_can_be_disabled(): void
    {
        config(['login.session_max_lifetime' => 0]);
        $this->signIn();

        $this->travel(1)->year();

        $this->get('/admin')->assertOk();
    }

    public function test_sessions_without_a_login_time_are_ended(): void
    {
        $this->signIn()->withSession(['login.at' => null])->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_the_confirmation_page_forces_a_new_login(): void
    {
        $this->signIn()->get('/admin/confirm-login')->assertOk()->assertSee('login/redirect/bitbucket?confirm=1');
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

        $this->followingRedirects()->get('/admin')->assertOk()->assertSee('Your session has expired.')->assertSee('Sign in with Bitbucket');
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
