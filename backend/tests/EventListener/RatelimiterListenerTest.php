<?php

namespace App\Tests\EventListener;

use App\EventListener\RatelimiterListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class RatelimiterListenerTest extends TestCase
{
    private function makeFactory(int $limit = 100): RateLimiterFactory
    {
        return new RateLimiterFactory([
            'id'       => 'test_limiter',
            'policy'   => 'fixed_window',
            'limit'    => $limit,
            'interval' => '1 minute',
        ], new InMemoryStorage());
    }

    private function makeEvent(string $method, string $uri): RequestEvent
    {
        $event = $this->createMock(RequestEvent::class);
        $event->method('getRequest')->willReturn(Request::create($uri, $method));
        return $event;
    }

    public function testOptionsRequest_isSkipped(): void
    {
        // limit=0 : toute requête API serait bloquée sauf OPTIONS
        $listener = new RatelimiterListener($this->makeFactory(0), $this->makeFactory(0), $this->makeFactory(0));

        $event = $this->createMock(RequestEvent::class);
        $event->method('getRequest')->willReturn(Request::create('/api/seances', 'OPTIONS'));
        $event->expects($this->never())->method('setResponse');

        $listener->onKernelRequest($event);
    }

    public function testNonApiRequest_isSkipped(): void
    {
        $listener = new RatelimiterListener($this->makeFactory(0), $this->makeFactory(0), $this->makeFactory(0));

        $event = $this->createMock(RequestEvent::class);
        $event->method('getRequest')->willReturn(Request::create('/health', 'GET'));
        $event->expects($this->never())->method('setResponse');

        $listener->onKernelRequest($event);
    }

    public function testApiRequest_withinLimit_doesNotSetResponse(): void
    {
        $listener = new RatelimiterListener($this->makeFactory(100), $this->makeFactory(100), $this->makeFactory(100));

        $event = $this->createMock(RequestEvent::class);
        $event->method('getRequest')->willReturn(Request::create('/api/seances', 'GET'));
        $event->expects($this->never())->method('setResponse');

        $listener->onKernelRequest($event);
    }

    public function testApiRequest_overLimit_sets429Response(): void
    {
        // limit=1 : le premier consume épuise le quota, le second est rejeté
        $factory = $this->makeFactory(1);
        // Pré-consommer le seul token disponible pour l'IP de test (127.0.0.1)
        $factory->create('127.0.0.1')->consume(1);

        $listener = new RatelimiterListener($factory, $this->makeFactory(100), $this->makeFactory(100));

        $event = $this->createMock(RequestEvent::class);
        // Request::create initialise REMOTE_ADDR à 127.0.0.1
        $event->method('getRequest')->willReturn(Request::create('/api/seances', 'GET'));
        $event->expects($this->once())->method('setResponse');

        $listener->onKernelRequest($event);
    }
}
