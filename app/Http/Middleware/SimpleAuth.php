<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Str;

class SimpleAuth
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (null == ($user = $request->user())) {
            return redirect()->guest(route('login'));
        }

        $allowed = collect(explode(';', (string) config('deployment.user_domain')))
            ->map(fn ($domain) => strtolower(trim($domain)))
            ->filter();

        // Nobody may access the page as long as no domain is configured.
        abort_if($allowed->isEmpty(), 403, 'User is not allowed to access this page');

        $domain = strtolower(Str::afterLast((string) $user->email, '@'));
        abort_unless($allowed->contains($domain), 403, 'Domain of user is not allowed to access this page');

        return $next($request);
    }
}
