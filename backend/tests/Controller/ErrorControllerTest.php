<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ErrorControllerTest extends WebTestCase
{
    public function testUnknownRoute_returns404WithJsonError(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/route-inexistante-' . uniqid());

        $this->assertResponseStatusCodeSame(404);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testUnauthorizedAccess_withoutToken_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/users/');

        $this->assertResponseStatusCodeSame(401);
    }
}
