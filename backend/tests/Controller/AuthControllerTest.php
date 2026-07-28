<?php

namespace App\Tests\Controller;

final class AuthControllerTest extends AbstractApiTestCase
{
    public function testLogin_withValidCredentials_returns200WithToken(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'admin@convention.com', 'password' => 'adminpassword123!'])
        );

        $this->assertResponseStatusCodeSame(200);
        $jwtCookie = $client->getCookieJar()->get('jwt');
        $this->assertNotNull($jwtCookie, 'Le cookie JWT doit être présent dans la réponse de connexion');
        $this->assertNotEmpty($jwtCookie->getValue());
    }

    public function testLogin_withInvalidCredentials_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'admin@convention.com', 'password' => 'wrongpassword'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLogin_withUnknownEmail_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'nobody@example.com', 'password' => 'somepassword'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // GET /api/me
    // =========================================================

    public function testMe_authenticated_returns200WithRoles(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/me');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('roles', $data);
        $this->assertContains('ROLE_ADMIN', $data['roles']);
    }

    public function testMe_asSuperAdmin_returns200(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request('GET', '/api/me');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertContains('ROLE_SUPER_ADMIN', $data['roles']);
    }

    public function testMe_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/me');

        $this->assertResponseStatusCodeSame(401);
    }
}
