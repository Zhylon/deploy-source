<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class GitLabTest extends ProviderTestCase
{
    protected string $provider = 'gitlab';

    public function test_a_push_is_accepted(): void
    {
        $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => 'Push Hook', 'X-Gitlab-Token' => 'secret'])->assertStatus(202);

        $this->assertPushed('da1560886d4f094c3e6c9ef40349f7d38b5d27d7');
    }

    public function test_an_invalid_or_missing_token_is_rejected(): void
    {
        $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => 'Push Hook', 'X-Gitlab-Token' => 'wrong'])->assertForbidden();
        $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => 'Push Hook'])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_other_events_are_ignored(): void
    {
        foreach (['Tag Push Hook', 'Issue Hook'] as $event) {
            $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => $event, 'X-Gitlab-Token' => 'secret'])->assertJson(['message' => 'Ignored']);
        }

        Queue::assertNothingPushed();
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    private function sign(string $body, array $headers = [], ?int $timestamp = null, string $key = 'a-key-with-enough-bytes'): array
    {
        $timestamp ??= now()->getTimestamp();

        return $headers + [
            'X-Gitlab-Event' => 'Push Hook',
            'webhook-id' => 'msg-1',
            'webhook-timestamp' => (string) $timestamp,
            'webhook-signature' => 'v1,'.base64_encode(hash_hmac('sha256', "msg-1.$timestamp.$body", $key, true)),
        ];
    }

    private function useSigningToken(): void
    {
        $this->webhook->update(['secret' => 'whsec_'.base64_encode('a-key-with-enough-bytes')]);
    }

    public function test_a_signed_push_is_accepted(): void
    {
        $this->useSigningToken();
        $headers = $this->sign($this->fixture('push'));

        $this->deliver($this->fixture('push'), ['webhook-signature' => 'v1,b2xk '.$headers['webhook-signature']] + $headers)->assertStatus(202);

        $this->assertPushed('da1560886d4f094c3e6c9ef40349f7d38b5d27d7');
    }

    public function test_the_signature_matches_the_specification(): void
    {
        // Calculated with "openssl dgst -sha256 -mac HMAC" independently of the implementation.
        $this->travelTo('2026-07-04 12:00:00');
        $this->useSigningToken();

        $this->deliver('{"a":1}', [
            'X-Gitlab-Event' => 'Issue Hook', 'webhook-id' => 'msg-1', 'webhook-timestamp' => '1783166400',
            'webhook-signature' => 'v1,drrWrqCuPVse9IYaT52ZvPo3P9Qk7lBcZHHAUx5FUh4=',
        ])->assertJson(['message' => 'Ignored']);
    }

    public function test_invalid_signatures_are_rejected(): void
    {
        $this->useSigningToken();
        $body = $this->fixture('push');
        $token = $this->webhook->secret;

        $requests = [
            'other key' => $this->sign($body, key: 'another-key'),
            'other body' => $this->sign($body.' '),
            'other id' => $this->sign($body, ['webhook-id' => 'msg-2']),
            'too old' => $this->sign($body, timestamp: now()->getTimestamp() - 301),
            'in the future' => $this->sign($body, timestamp: now()->getTimestamp() + 301),
            'no timestamp' => $this->sign($body, ['webhook-timestamp' => '']),
            'no signature' => $this->sign($body, ['webhook-signature' => '']),
            'only the token' => ['X-Gitlab-Event' => 'Push Hook', 'X-Gitlab-Token' => $token],
        ];
        foreach ($requests as $name => $headers) {
            $this->assertSame(403, $this->deliver($body, $headers)->getStatusCode(), $name);
        }

        Queue::assertNothingPushed();
    }

    public function test_a_signing_token_without_a_valid_key_never_matches(): void
    {
        $this->webhook->update(['secret' => 'whsec_']);

        $this->deliver($this->fixture('push'), $this->sign($this->fixture('push'), key: ''))->assertForbidden();
    }
}
