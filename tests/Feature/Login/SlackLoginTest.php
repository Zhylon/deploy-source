<?php

namespace Tests\Feature\Login;

class SlackLoginTest extends LoginTestCase
{
    protected string $provider = 'slack';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.slack' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/callback']]);
        $this->configure(['allowed_teams' => 'T0G9PQBBK']);
    }

    private function fakeMember(string $team): void
    {
        $this->fakeIdentity(raw: ['ok' => true, 'user' => ['id' => '1234', 'email' => 'jane@example.com'], 'team' => ['id' => $team]]);
    }

    public function test_the_workspace_is_preselected(): void
    {
        $location = $this->get('/login/redirect/slack')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://slack.com/oauth/v2/authorize', $location);
        $this->assertStringContainsString('team=T0G9PQBBK', $location);
        $this->assertStringContainsString('user_scope=identity.basic', $location);
    }

    public function test_members_of_the_workspace_can_sign_in(): void
    {
        $this->fakeMember('T0G9PQBBK');

        $this->assertLoginAccepted();
    }

    public function test_members_of_other_workspaces_are_rejected(): void
    {
        $this->configure(['allowed_teams' => 'T0G9PQBBK', 'allowed_users' => 'jane@example.com']);
        $this->fakeMember('T99999999');

        $this->assertLoginRejected();
    }

    public function test_the_login_is_rejected_without_a_configured_workspace(): void
    {
        $this->configure(['allowed_teams' => null, 'allowed_domains' => 'example.com']);
        $this->fakeMember('T0G9PQBBK');

        $this->assertLoginRejected();
    }

    public function test_the_provider_can_be_disabled(): void
    {
        $this->configure(['enabled' => false]);

        $this->get('/login/redirect/slack')->assertNotFound();
    }
}
