<?php

namespace App\Tests\Controller;

use App\Repository\ClientRepository;

/**
 * Tests pour ClientController.
 *
 * Routes couvertes :
 *   GET    /api/clients          (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   GET    /api/clients/{id}     (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   POST   /api/clients          (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   PUT    /api/clients/{id}     (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   DELETE /api/clients/{id}     (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 */
final class ClientControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/clients
    // =========================================================

    public function testGetClients_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/clients');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('totalPages', $data);
    }

    public function testGetClients_withPagination_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/clients?page=1');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame(1, $data['page']);
    }

    public function testGetClients_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request('GET', '/api/clients');

        $this->assertResponseStatusCodeSame(403);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testGetClients_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/clients');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // GET /api/clients/{id}
    // =========================================================

    public function testGetClientById_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstClientId();

        $client->request('GET', '/api/clients/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetClientById_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/clients/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testGetClientById_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstClientId();

        $client->request('GET', '/api/clients/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testGetClientById_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/clients/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/clients
    // =========================================================

    public function testCreateClient_asAdmin_returns201(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'POST',
            '/api/clients',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'           => 'Client Test ' . uniqid(),
                'type'           => 'Entreprise',
                'sIRENSIRET'     => '987654321',
                'representative' => 'Jane Doe',
                'job'            => 'Directrice',
                'email'          => 'client_' . uniqid() . '@test.com',
                'phone'          => '+33600000000',
                'address'        => '1 rue du Test',
                'postalCode'     => 75001,
                'city'           => 'Paris',
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateClient_withMissingRequiredField_returns400(): void
    {
        $client = $this->getAdminClient();
        // Manque le champ "name" obligatoire (NotBlank)
        $client->request(
            'POST',
            '/api/clients',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'type'           => 'Entreprise',
                'sIRENSIRET'     => '123456789',
                'representative' => 'Jean Test',
                'job'            => 'Testeur',
                'email'          => 'missing_name_' . uniqid() . '@test.com',
                'phone'          => '+33600000000',
                'address'        => '1 rue Test',
                'postalCode'     => 75001,
                'city'           => 'Paris',
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testCreateClient_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request(
            'POST',
            '/api/clients',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Test', 'email' => 'x@test.com'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateClient_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/clients',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Test'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // PUT /api/clients/{id}
    // =========================================================

    public function testEditClient_asAdmin_returns204(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstClientId();

        $client->request(
            'PUT',
            '/api/clients/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Nom modifié ' . uniqid()])
        );

        $this->assertResponseStatusCodeSame(204);
    }

    public function testEditClient_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'PUT',
            '/api/clients/999999',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Nom modifié'])
        );

        // Symfony renvoie 404 si l'entité n'existe pas (ParamConverter)
        $this->assertResponseStatusCodeSame(404);
    }

    public function testEditClient_withInvalidData_returns400(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstClientId();

        // Envoyer un nom vide déclenche @Assert\NotBlank → 400
        $client->request(
            'PUT',
            '/api/clients/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => ''])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testEditClient_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstClientId();

        $client->request(
            'PUT',
            '/api/clients/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Nom modifié'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testEditClient_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'PUT',
            '/api/clients/1',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Nom modifié'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // DELETE /api/clients/{id}
    // =========================================================

    public function testDeleteClient_asAdmin_returns204(): void
    {
        // Créer un client sans convention pour pouvoir le supprimer sans contrainte FK
        $client = $this->getAdminClient();
        $uniqueEmail = 'delete_client_' . uniqid() . '@test.com';

        $client->request(
            'POST',
            '/api/clients',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'           => 'À Supprimer ' . uniqid(),
                'type'           => 'Entreprise',
                'sIRENSIRET'     => '000000001',
                'representative' => 'Rep Test',
                'job'            => 'Testeur',
                'email'          => $uniqueEmail,
                'phone'          => '+33600000002',
                'address'        => '2 rue Test',
                'postalCode'     => 75002,
                'city'           => 'Lyon',
            ])
        );
        $this->assertResponseStatusCodeSame(201);

        $repo = static::getContainer()->get(ClientRepository::class);
        $clientEntity = $repo->findOneBy(['email' => $uniqueEmail]);
        $this->assertNotNull($clientEntity);

        $client->request('DELETE', '/api/clients/' . $clientEntity->getId());

        $this->assertResponseStatusCodeSame(204);
    }

    public function testDeleteClient_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('DELETE', '/api/clients/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteClient_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstClientId();

        $client->request('DELETE', '/api/clients/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDeleteClient_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/clients/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // Helper
    // =========================================================

    private function getFirstClientId(): int
    {
        $repo = static::getContainer()->get(ClientRepository::class);
        $clientEntity = $repo->findOneBy([]);

        if (!$clientEntity) {
            throw new \RuntimeException('Aucun client en base de test. Lance les fixtures.');
        }

        return $clientEntity->getId();
    }
}
