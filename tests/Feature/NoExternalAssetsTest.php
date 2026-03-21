<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Webhook;
use DOMDocument;
use DOMElement;
use Exception;
use Tests\TestCase;

class NoExternalAssetsTest extends TestCase
{
    /**
     * Only links may leave the application, but no resource may be loaded from a foreign host.
     */
    private function assertNoExternalAssets(string $html): void
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR);

        $host = parse_url(config('app.url'), PHP_URL_HOST);
        foreach ($document->getElementsByTagName('*') as $element) {
            /** @var DOMElement $element */
            $urls = [$element->getAttribute('src'), $element->getAttribute('srcset'), $element->tagName === 'link' ? $element->getAttribute('href') : ''];
            foreach (array_filter($urls) as $url) {
                $this->assertContains(parse_url($url, PHP_URL_HOST), [null, $host], "Foreign asset: $url");
            }
        }

        $this->assertDoesNotMatchRegularExpression('#(url\(|@import)\s*[\'"]?(https?:)?//#i', $html);
    }

    public function test_the_pages_only_load_local_assets(): void
    {
        $this->assertNoExternalAssets($this->get('/')->assertOk()->getContent());
        $this->assertNoExternalAssets($this->get('/admin/login')->assertOk()->getContent());

        Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
        Webhook::factory()->create();
        $this->signIn();
        foreach (['/admin', '/admin/deploy', '/admin/scripts', '/admin/scripts/create', '/admin/history', '/admin/history/1', '/admin/activity', '/admin/webhooks', '/admin/webhooks/create', '/admin/webhooks/1', '/admin/users', '/admin/confirm-login'] as $url) {
            $this->assertNoExternalAssets($this->get($url)->assertOk()->getContent());
        }
    }

    public function test_the_error_pages_only_load_local_assets(): void
    {
        foreach ([403, 404, 419, 500, 503] as $code) {
            $this->assertNoExternalAssets(view("errors.$code", ['exception' => new Exception])->render());
        }
    }

    public function test_the_manifest_uses_a_local_icon(): void
    {
        $this->assertSame(asset('images/logo.svg'), $this->get('/manifest.json')->json('icons.0.src'));
        $this->assertFileExists(public_path('images/logo.svg'));
    }
}
