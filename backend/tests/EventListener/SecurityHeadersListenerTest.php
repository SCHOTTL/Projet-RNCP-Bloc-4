<?php

namespace App\Tests\EventListener;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels pour SecurityHeadersListener.
 *
 * Vérifie que les headers de sécurité sont ajoutés sur les routes /api
 * et non sur les routes hors /api.
 */
final class SecurityHeadersListenerTest extends WebTestCase
{
    public function testSecurityHeaders_presentOnApiRoute(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/clients');

        $response = $client->getResponse();
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame('1; mode=block', $response->headers->get('X-Xss-Protection'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
    }

    public function testSecurityHeaders_absentOnNonApiRoute(): void
    {
        $client = static::createClient();
        // Une route inexistante hors /api déclenche un 404 mais pas les headers de sécurité
        $client->request('GET', '/non-api-path');

        $response = $client->getResponse();
        $this->assertNull($response->headers->get('X-Content-Type-Options'));
        $this->assertNull($response->headers->get('X-Frame-Options'));
    }
}
