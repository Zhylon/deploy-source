<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only allows resources of the application itself. Inline scripts and styles need the nonce.
 */
class ContentSecurityPolicy
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->policy($nonce));
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function policy(string $nonce): string
    {
        // The development server of Vite, e.g. "http://[::1]:5173"
        $dev = Vite::isRunningHot() ? ' '.rtrim((string) file_get_contents(Vite::hotFile())) : '';
        $style = $dev ? "'unsafe-inline'" : "'nonce-$nonce'";

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-$nonce'$dev",
            "style-src 'self' $style$dev",
            // Bootstrap embeds the icons of its components as data URLs.
            "img-src 'self' data:$dev",
            "font-src 'self'$dev",
            "connect-src 'self'$dev".str_replace(' http', ' ws', $dev),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
