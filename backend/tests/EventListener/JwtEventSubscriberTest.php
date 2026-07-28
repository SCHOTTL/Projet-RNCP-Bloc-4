<?php

namespace App\Tests\EventListener;

use App\EventListener\JwtEventSubscriber;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class JwtEventSubscriberTest extends TestCase
{
    private function makeSubscriber(?Request $request = null): array
    {
        $logger  = $this->createMock(LoggerInterface::class);
        $stack   = $this->createMock(RequestStack::class);
        $stack->method('getCurrentRequest')->willReturn($request ?? Request::create('/api/test'));
        return [$logger, new JwtEventSubscriber($logger, $stack)];
    }

    public function testGetSubscribedEvents_returnsCorrectMapping(): void
    {
        $events = JwtEventSubscriber::getSubscribedEvents();

        $this->assertArrayHasKey('lexik_jwt_authentication.on_jwt_not_found', $events);
        $this->assertArrayHasKey('lexik_jwt_authentication.on_jwt_invalid', $events);
    }

    public function testOnJwtNotFound_logsWarning(): void
    {
        [$logger, $subscriber] = $this->makeSubscriber();

        $logger->expects($this->once())
            ->method('warning')
            ->with('JWT absent sur une route protégée', $this->isType('array'));

        $event = $this->createMock(JWTNotFoundEvent::class);
        $subscriber->onJwtNotFound($event);
    }

    public function testOnJwtNotFound_withoutRequest_logsUnknown(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $stack  = $this->createMock(RequestStack::class);
        $stack->method('getCurrentRequest')->willReturn(null);
        $subscriber = new JwtEventSubscriber($logger, $stack);

        $logger->expects($this->once())
            ->method('warning')
            ->with('JWT absent sur une route protégée', ['ip' => 'unknown', 'path' => 'unknown']);

        $event = $this->createMock(JWTNotFoundEvent::class);
        $subscriber->onJwtNotFound($event);
    }

    public function testOnJwtInvalid_logsWarning(): void
    {
        [$logger, $subscriber] = $this->makeSubscriber();

        $logger->expects($this->once())
            ->method('warning')
            ->with('JWT invalide ou expiré', $this->isType('array'));

        $event = $this->createMock(JWTInvalidEvent::class);
        $subscriber->onJwtInvalid($event);
    }

    public function testOnJwtInvalid_withoutRequest_logsUnknown(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $stack  = $this->createMock(RequestStack::class);
        $stack->method('getCurrentRequest')->willReturn(null);
        $subscriber = new JwtEventSubscriber($logger, $stack);

        $logger->expects($this->once())
            ->method('warning')
            ->with('JWT invalide ou expiré', ['ip' => 'unknown', 'path' => 'unknown']);

        $event = $this->createMock(JWTInvalidEvent::class);
        $subscriber->onJwtInvalid($event);
    }
}
