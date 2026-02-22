<?php

namespace App\Http\Middleware;

use App\Login\LoginSession;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends sessions after their maximum lifetime, even if they are still in use.
 */
class EnsureSessionIsFresh
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! LoginSession::isExpired($request)) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->guest(Filament::getLoginUrl())->withErrors(['login' => __('Your session has expired. Please sign in again.')]);
    }
}
