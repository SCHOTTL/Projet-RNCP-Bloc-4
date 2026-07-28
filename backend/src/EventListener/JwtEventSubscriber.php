<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class JwtEventSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private LoggerInterface $logger,
        private RequestStack $requestStack,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            'lexik_jwt_authentication.on_jwt_not_found' => 'onJwtNotFound',
            'lexik_jwt_authentication.on_jwt_invalid'   => 'onJwtInvalid',
        ];
    }

    public function onJwtNotFound(JWTNotFoundEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $this->logger->warning('JWT absent sur une route protégée', [
            'ip'   => $request?->getClientIp() ?? 'unknown',
            'path' => $request?->getPathInfo() ?? 'unknown',
        ]);
    }

    public function onJwtInvalid(JWTInvalidEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $this->logger->warning('JWT invalide ou expiré', [
            'ip'   => $request?->getClientIp() ?? 'unknown',
            'path' => $request?->getPathInfo() ?? 'unknown',
        ]);
    }
}
