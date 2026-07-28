<?php

namespace App\Tests\Controller;

use App\Controller\SentryController;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests unitaires pour SentryController.
 * La route /_sentry-test utilise une annotation legacy non reconnue en Symfony 7,
 * donc on teste le contrôleur directement.
 */
final class SentryControllerTest extends TestCase
{
    public function testTestLog_logsErrorAndThrowsRuntimeException(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with('My custom logged error.');

        $controller = new SentryController($logger);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Example exception.');

        $controller->testLog();
    }
}
