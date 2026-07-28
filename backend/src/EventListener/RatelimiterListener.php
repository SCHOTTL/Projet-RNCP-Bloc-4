<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class RatelimiterListener
{
    public function __construct(
        private RateLimiterFactory $apiLimiter,
        private RateLimiterFactory $loginLimiter,
        private RateLimiterFactory $resetPasswordLimiter,
    ) {}

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ($request->getMethod() === 'OPTIONS') {
            return;
        }

        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        if ($request->getPathInfo() === '/api/login') {
            $limiter = $this->loginLimiter->create($request->getClientIp());
        } elseif (str_starts_with($request->getPathInfo(), '/api/reset-password/')) {
            $limiter = $this->resetPasswordLimiter->create($request->getClientIp());
        } else {
            $limiter = $this->apiLimiter->create($request->getClientIp());
        }

        if (!$limiter->consume(1)->isAccepted()) {
            $event->setResponse(new JsonResponse(
                ['error' => 'Trop de requêtes.'],
                Response::HTTP_TOO_MANY_REQUESTS
            ));
        }
    }
}
