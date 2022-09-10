<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsApproved
{
    /**
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        abort_if(null === $request->user()?->approved_at, 403, __('Your account has not been approved yet.'));

        return $next($request);
    }
}
