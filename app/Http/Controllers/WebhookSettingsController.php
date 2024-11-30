<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebhookRequest;
use App\Models\Webhook;
use App\Support\Deployer;
use App\Webhooks\WebhookManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WebhookSettingsController
{
    public function index(WebhookManager $manager): View
    {
        return view('webhooks.index', [
            'webhooks' => Webhook::with('latestDelivery')->orderBy('name')->get(),
            'providers' => $manager->providers(),
        ]);
    }

    public function create(WebhookManager $manager): View
    {
        return view('webhooks.create', [
            'providers' => $manager->providers(),
            'actions' => Deployer::getScripts()->keys()->mapWithKeys(fn ($key) => [$key => Deployer::getSources()->get($key, $key)]),
        ]);
    }

    public function store(WebhookRequest $request): RedirectResponse
    {
        $webhook = Webhook::create($request->validated() + ['secret' => Webhook::generateSecret()]);

        return $this->showSecret($webhook, __('The webhook was created.'));
    }

    public function show(WebhookManager $manager, Webhook $webhook): View
    {
        return view('webhooks.show', [
            'webhook' => $webhook,
            'provider' => $manager->providers()[$webhook->provider] ?? $webhook->provider,
            'deliveries' => $webhook->deliveries()->latest('id')->get(),
        ]);
    }

    public function secret(Webhook $webhook): RedirectResponse
    {
        $webhook->update(['secret' => Webhook::generateSecret()]);

        return $this->showSecret($webhook, __('A new secret was generated, the old one is no longer valid.'));
    }

    public function toggle(Webhook $webhook): RedirectResponse
    {
        $webhook->update(['active' => ! $webhook->active]);

        return redirect()->route('webhooks.show', $webhook)
            ->with('success', $webhook->active ? __('The webhook was enabled.') : __('The webhook was disabled.'));
    }

    public function destroy(Webhook $webhook): RedirectResponse
    {
        $webhook->delete();

        return redirect()->route('webhooks.index')->with('success', __('The webhook was deleted.'));
    }

    /**
     * The secret is only shown once.
     */
    private function showSecret(Webhook $webhook, string $message): RedirectResponse
    {
        return redirect()->route('webhooks.show', $webhook)->with(['success' => $message, 'secret' => $webhook->secret]);
    }
}
