<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApproved
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->deactivated_at !== null, 403, __('Your account has been deactivated.'));
        abort_if($request->user()?->approved_at === null, 403, __('Your account has not been approved yet.'));

        return $next($request);
    }
}
