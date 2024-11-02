@props(['name', 'props' => []])
<div {{ $attributes->merge(['data-vue' => $name, 'data-props' => json_encode((object) $props)]) }}>
    <noscript>{{ __('Please enable JavaScript to use this page.') }}</noscript>
</div>
