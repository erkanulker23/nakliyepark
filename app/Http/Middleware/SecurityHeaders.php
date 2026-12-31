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

        // Hesaplama araçlarının gömme sayfaları başka sitelerde açılabilir; diğer her sayfa çerçevelenemez
        $embeddable = $request->routeIs('tools.*.embed');
        if ($embeddable) {
            $response->headers->remove('X-Frame-Options');
        } else {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }
        $response->headers->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors ".($embeddable ? '*' : "'self'"));
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Türkçe karakterlerin doğru görünmesi için HTML yanıtlarında charset zorunlu
        $contentType = $response->headers->get('Content-Type');
        if ($contentType === null || str_starts_with($contentType, 'text/html')) {
            $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        }
        $response->headers->set('X-XSS-Protection', '0');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), microphone=(), camera=()');

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // Giriş yapmış kullanıcının sayfaları tarayıcıda saklanmaz; ziyaretçi sayfaları her seferinde doğrulanır
        $response->headers->set('Cache-Control', $request->user()
            ? 'private, no-store, max-age=0'
            : 'private, no-cache, must-revalidate, max-age=0');

        // Location header'da newline varsa kaldır (log hatası ve yanlış yönlendirme önlemi)
        if ($response->headers->has('Location')) {
            $location = $response->headers->get('Location');
            if ($location !== null && $location !== '') {
                $response->headers->set('Location', preg_replace('/[\r\n\x00]/', '', $location));
            }
        }

        return $response;
    }
}
