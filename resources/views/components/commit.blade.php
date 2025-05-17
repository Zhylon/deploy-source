@props(['commit'])
@if($commit['sha'] ?? null)
    <span class="font-monospace">{{ substr($commit['sha'], 0, 7) }}</span>
    <span class="text-break">{{ Str::limit(Str::before($commit['message'] ?? '', "\n"), 80) }}</span>
    @if($commit['author'] ?? null)
        <small class="text-body-secondary">{{ $commit['author'] }}</small>
    @endif
@else
    <span class="text-body-secondary">{{ __('unknown') }}</span>
@endif
