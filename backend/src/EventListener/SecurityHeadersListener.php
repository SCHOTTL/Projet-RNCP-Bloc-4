<?php

namespace App\EventListener;

use Symfony\Component\HttpKernel\Event\ResponseEvent;

final class SecurityHeadersListener
{
    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();

        $path = $request->getPathInfo();

        if (!str_starts_with($path, '/api')) {
            return;
        }

        if (str_starts_with($path, '/api/doc')) {
            return;
        }

        $response = $event->getResponse();
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
    }
}
