<?php

namespace App\Http\Middleware;

use App\Login\LoginSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Asks the user to confirm the identity if the login is too long ago.
 */
class EnsureLoginIsRecent
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (LoginSession::isConfirmed($request)) {
            return $next($request);
        }

        // Only pages can be opened again after the login.
        redirect()->setIntendedUrl($request->isMethod('GET') ? $request->fullUrl() : url()->previous(route('index')));

        return redirect()->route('filament.admin.auth.confirm');
    }
}
