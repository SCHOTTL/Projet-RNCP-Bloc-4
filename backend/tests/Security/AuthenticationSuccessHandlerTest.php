<?php

namespace App\Tests\Security;

use App\Security\AuthenticationSuccessHandler;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\User\UserInterface;

final class AuthenticationSuccessHandlerTest extends TestCase
{
    public function testGetSubscribedEvents_returnsCorrectEvent(): void
    {
        $events = AuthenticationSuccessHandler::getSubscribedEvents();

        $this->assertArrayHasKey('lexik_jwt_authentication.on_authentication_success', $events);
        $this->assertSame('onAuthenticationSuccess', $events['lexik_jwt_authentication.on_authentication_success']);
    }

    public function testOnAuthenticationSuccess_addsRolesToData(): void
    {
        $user = $this->createMock(UserInterface::class);
        $user->method('getRoles')->willReturn(['ROLE_ADMIN', 'ROLE_FORMATEUR']);

        $event = $this->createMock(AuthenticationSuccessEvent::class);
        $event->method('getUser')->willReturn($user);
        $event->method('getData')->willReturn(['token' => 'some.jwt.token']);
        $event->expects($this->once())
            ->method('setData')
            ->with($this->callback(fn(array $data) =>
                isset($data['token']) &&
                isset($data['roles']) &&
                in_array('ROLE_ADMIN', $data['roles'])
            ));

        $logger = $this->createMock(LoggerInterface::class);
        $requestStack = $this->createMock(RequestStack::class);
        $handler = new AuthenticationSuccessHandler($logger, $requestStack);
        $handler->onAuthenticationSuccess($event);
    }
}
