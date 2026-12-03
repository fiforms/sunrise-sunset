<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A response that sets a cookie is not shared by Cloudflare or other caches. Responses deliberately marked
 * "Cache-Control: public" are the same for everyone, so the session/XSRF cookies the web group adds are dropped.
 * Registered as global middleware so it runs after the session middleware has added them.
 */
class StripCookiesFromPublicResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->headers->hasCacheControlDirective('public')) {
            foreach ($response->headers->getCookies() as $cookie) {
                $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
            }
        }

        return $response;
    }
}
