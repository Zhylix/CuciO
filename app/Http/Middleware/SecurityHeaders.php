<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (! $response->headers->has('Content-Security-Policy')) {
            $isViteHot = app()->isLocal() && file_exists(public_path('hot'));
            $viteHttp = $isViteHot ? ' http://localhost:* http://127.0.0.1:*' : '';
            $viteWs = $isViteHot ? ' ws://localhost:* ws://127.0.0.1:*' : '';

            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'{$viteHttp}; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$viteHttp}; font-src 'self' https://fonts.gstatic.com data:{$viteHttp}; img-src 'self' data: blob:{$viteHttp}; connect-src 'self'{$viteHttp}{$viteWs}; object-src 'none'; base-uri 'self'; frame-ancestors 'self'"
            );
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
