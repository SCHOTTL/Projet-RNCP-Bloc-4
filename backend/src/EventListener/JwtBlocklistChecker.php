<?php

namespace App\EventListener;

use App\Repository\JwtBlocklistRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTDecodedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class JwtBlocklistChecker implements EventSubscriberInterface
{
    public function __construct(private JwtBlocklistRepository $repository) {}

    public static function getSubscribedEvents(): array
    {
        return [
            'lexik_jwt_authentication.on_jwt_decoded' => 'onJwtDecoded',
        ];
    }

    public function onJwtDecoded(JWTDecodedEvent $event): void
    {
        $payload = $event->getPayload();
        $jti = $payload['jti'] ?? null;

        if ($jti !== null && $this->repository->isBlocked($jti)) {
            $event->markAsInvalid();
        }
    }
}
