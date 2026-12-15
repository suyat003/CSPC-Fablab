<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page served to someone signed in is never kept by the browser.
 *
 * Without this, signing out and pressing Back showed the last page from the
 * browser's cache, an order list or someone's details still on screen though
 * the session was gone. no-store makes the browser ask the server again,
 * which sends a signed-out visitor to the sign-in page. Pages for visitors
 * (the landing page, sign-in) stay cacheable.
 *
 * The layout holds the other half: a page the browser restores from its
 * back-forward memory anyway reloads itself (layout.app).
 */
class NoStoreWhenSignedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() !== null) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
