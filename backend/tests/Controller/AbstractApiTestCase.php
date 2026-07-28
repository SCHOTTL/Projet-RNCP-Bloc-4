<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Classe de base pour les tests d'API avec authentification JWT.
 * Prérequis : la base de test doit être seedée avec les fixtures (php bin/console doctrine:fixtures:load --env=test).
 */
abstract class AbstractApiTestCase extends WebTestCase
{
    /**
     * Crée un client HTTP authentifié via JWT.
     * Effectue une requête POST /api/login pour obtenir le token,
     * puis injecte le header Authorization sur toutes les requêtes suivantes.
     */
    protected function getAuthenticatedClient(string $email, string $password): KernelBrowser
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/api/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => $email, 'password' => $password])
        );

        $jwtCookie = $client->getCookieJar()->get('jwt');

        if (!$jwtCookie) {
            throw new \RuntimeException(
                sprintf(
                    "Impossible d'obtenir un token JWT pour %s. La base de test est-elle seedée avec les fixtures ?",
                    $email
                )
            );
        }

        return $client;
    }

    /** Client authentifié avec ROLE_ADMIN */
    protected function getAdminClient(): KernelBrowser
    {
        return $this->getAuthenticatedClient('admin@convention.com', 'adminpassword123!');
    }

    /** Client authentifié avec ROLE_SUPER_ADMIN */
    protected function getSuperAdminClient(): KernelBrowser
    {
        return $this->getAuthenticatedClient('superadmin@convention.com', 'superadminpassword123!');
    }

    /** Client authentifié avec ROLE_FORMATEUR uniquement (accès limité) */
    protected function getFormateurClient(): KernelBrowser
    {
        return $this->getAuthenticatedClient('formateur@convention.com', 'userpassword123!');
    }
}
