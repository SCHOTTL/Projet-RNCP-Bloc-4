<?php

namespace App\Tests\Service;

use App\Service\SecurityLogger;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class SecurityLoggerTest extends TestCase
{
    public function testLogFailedLogin_callsWarning(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with(
                'Tentative de connexion échouée',
                $this->callback(fn(array $ctx) =>
                    $ctx['email'] === 'user@test.com' &&
                    $ctx['ip'] === '127.0.0.1' &&
                    $ctx['timestamp'] instanceof \DateTimeImmutable
                )
            );

        $service = new SecurityLogger($logger);
        $service->logFailedLogin('user@test.com', '127.0.0.1');
    }

    public function testLogAccessDenied_callsWarning(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with(
                'Accès refusé',
                $this->callback(fn(array $ctx) =>
                    $ctx['route'] === '/api/formateurs' &&
                    $ctx['ip'] === '192.168.1.1' &&
                    $ctx['timestamp'] instanceof \DateTimeImmutable
                )
            );

        $service = new SecurityLogger($logger);
        $service->logAccessDenied('/api/formateurs', '192.168.1.1');
    }

    public function testLogUnauthorizedAction_callsError(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with(
                'Action non autorisée',
                $this->callback(fn(array $ctx) =>
                    $ctx['action'] === 'delete_user' &&
                    $ctx['user_id'] === 42 &&
                    $ctx['timestamp'] instanceof \DateTimeImmutable
                )
            );

        $service = new SecurityLogger($logger);
        $service->logUnauthorizedAction('delete_user', 42);
    }
}
