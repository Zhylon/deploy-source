<footer {{ $attributes->merge(['class' => 'zhylon-credits text-center text-muted small py-4']) }}>
    <a href="{{ config('zhylon.credits.website') }}" target="_blank" rel="noopener noreferrer" class="text-reset mx-2">
        {{ __('zhylon.built_with') }}
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#dc3545" role="img" aria-label="{{ __('zhylon.love') }}"><path d="M12 21s-7.5-4.9-10-9.3C.2 8.4 1.7 4 5.7 4c2.5 0 4.3 1.3 6.3 3.7C14 5.3 15.8 4 18.3 4c4 0 5.5 4.4 3.7 7.7C19.5 16.1 12 21 12 21z"/></svg>
        {{ __('zhylon.by') }}
    </a>
    <a href="{{ config('zhylon.credits.sponsor') }}" target="_blank" rel="noopener noreferrer" class="text-reset mx-2">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8z"/></svg>
        {{ __('zhylon.sponsor') }}
    </a>
    <a href="{{ config('zhylon.credits.coffee') }}" target="_blank" rel="noopener noreferrer" class="text-reset mx-2">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 0 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4zM6 2v2M10 2v2M14 2v2"/></svg>
        {{ __('zhylon.coffee') }}
    </a>
</footer>
