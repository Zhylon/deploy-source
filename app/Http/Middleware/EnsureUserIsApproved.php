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
        // Guests are redirected to the login by the next middleware.
        $user = $request->user();

        abort_if($user && $user->deactivated_at !== null, 403, __('Your account has been deactivated.'));
        abort_if($user && $user->approved_at === null, 403, __('Your account has not been approved yet.'));

        return $next($request);
    }
}
