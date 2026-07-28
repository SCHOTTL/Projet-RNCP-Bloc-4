<?php

namespace App\Service;

use Psr\Log\LoggerInterface;

class SecurityLogger
{
    public function __construct(private LoggerInterface $logger) {}

    public function logFailedLogin(string $email, string $ip): void
    {
        $this->logger->warning('Tentative de connexion échouée', [
            'email' => $email,
            'ip' => $ip,
            'timestamp' => new \DateTimeImmutable()
        ]);
    }

    public function logAccessDenied(string $route, ?string $ip): void
    {
        $this->logger->warning('Accès refusé', [
            'route' => $route,
            'ip' => $ip,
            'timestamp' => new \DateTimeImmutable()
        ]);
    }

    public function logUnauthorizedAction(string $action, int $userId): void
    {
        $this->logger->error('Action non autorisée', [
            'action' => $action,
            'user_id' => $userId,
            'timestamp' => new \DateTimeImmutable()
        ]);
    }
}
