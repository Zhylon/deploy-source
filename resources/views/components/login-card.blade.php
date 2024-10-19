@props(['title', 'text'])
<div class="card login-card shadow-sm w-100">
    <div class="card-body p-4 p-sm-5 text-center">
        <img class="mb-4" src="{{ \App\Support\Deployer::logo() }}" alt="" width="72" height="72">
        <h1 class="h3">{{ $title }}</h1>
        <p class="text-body-secondary mb-4">{{ $text }}</p>
        <div class="d-grid gap-2">
            {{ $slot }}
        </div>
    </div>
</div>
