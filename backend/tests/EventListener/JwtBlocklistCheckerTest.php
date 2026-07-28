<?php

namespace App\Tests\EventListener;

use App\EventListener\JwtBlocklistChecker;
use App\Repository\JwtBlocklistRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTDecodedEvent;
use PHPUnit\Framework\TestCase;

final class JwtBlocklistCheckerTest extends TestCase
{
    public function testGetSubscribedEvents_returnsCorrectMapping(): void
    {
        $events = JwtBlocklistChecker::getSubscribedEvents();

        $this->assertArrayHasKey('lexik_jwt_authentication.on_jwt_decoded', $events);
    }

    public function testOnJwtDecoded_withBlockedJti_marksInvalid(): void
    {
        $repo = $this->createMock(JwtBlocklistRepository::class);
        $repo->method('isBlocked')->with('blocked-jti')->willReturn(true);

        $checker = new JwtBlocklistChecker($repo);

        $event = $this->createMock(JWTDecodedEvent::class);
        $event->method('getPayload')->willReturn(['jti' => 'blocked-jti']);
        $event->expects($this->once())->method('markAsInvalid');

        $checker->onJwtDecoded($event);
    }

    public function testOnJwtDecoded_withValidJti_doesNotMarkInvalid(): void
    {
        $repo = $this->createMock(JwtBlocklistRepository::class);
        $repo->method('isBlocked')->with('valid-jti')->willReturn(false);

        $checker = new JwtBlocklistChecker($repo);

        $event = $this->createMock(JWTDecodedEvent::class);
        $event->method('getPayload')->willReturn(['jti' => 'valid-jti']);
        $event->expects($this->never())->method('markAsInvalid');

        $checker->onJwtDecoded($event);
    }

    public function testOnJwtDecoded_withoutJti_doesNotCheckBlocklist(): void
    {
        $repo = $this->createMock(JwtBlocklistRepository::class);
        $repo->expects($this->never())->method('isBlocked');

        $checker = new JwtBlocklistChecker($repo);

        $event = $this->createMock(JWTDecodedEvent::class);
        $event->method('getPayload')->willReturn([]);
        $event->expects($this->never())->method('markAsInvalid');

        $checker->onJwtDecoded($event);
    }
}
