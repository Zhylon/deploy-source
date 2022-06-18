<?php

namespace Tests\Feature\Webhooks;

use Tests\TestCase;

class LegacyBitbucketTest extends TestCase
{
    private array $payload = ['push' => ['changes' => [['new' => ['name' => 'main']], ['new' => null]]]];

    protected function setUp(): void
    {
        parent::setUp();

        config(['deployment.webhook_secret' => 'secret', 'deployment.webhook_sources' => 'null:Select;main:deploy.sh main']);
    }

    public function test_a_push_executes_the_script_of_the_branch()
    {
        $this->expectScript('deploy.sh main');

        $this->postJson('/webhook/bitbucket?secret=secret', $this->payload)->assertOk();
    }

    public function test_pushes_to_other_branches_and_other_events_are_ignored()
    {
        $this->expectNoScript();

        $this->postJson('/webhook/bitbucket?secret=secret', ['push' => ['changes' => [['new' => ['name' => 'develop']]]]])->assertOk();
        $this->postJson('/webhook/bitbucket?secret=secret', ['issue' => []])->assertOk();
    }

    public function test_a_wrong_or_missing_secret_is_rejected()
    {
        $this->expectNoScript();

        $this->postJson('/webhook/bitbucket?secret=wrong', $this->payload)->assertForbidden();
        $this->postJson('/webhook/bitbucket?secret[]=secret', $this->payload)->assertForbidden();
        $this->postJson('/webhook/bitbucket', $this->payload)->assertForbidden();
    }

    public function test_the_webhook_is_disabled_without_a_configured_secret()
    {
        config(['deployment.webhook_secret' => null]);
        $this->expectNoScript();

        $this->postJson('/webhook/bitbucket?secret=', $this->payload)->assertForbidden();
    }
}
