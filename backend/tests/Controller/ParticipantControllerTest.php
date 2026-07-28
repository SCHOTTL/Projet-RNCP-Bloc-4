<?php

namespace App\Tests\Controller;

use App\Repository\ParticipantRepository;

/**
 * Tests pour ParticipantController.
 *
 * Routes couvertes :
 *   GET    /api/participants           (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   GET    /api/participants/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   POST   /api/participants           (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   PUT    /api/participants/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   DELETE /api/participants/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *
 * Note : la méthode updateParticipant contient un bug connu (variable $validator non injectée).
 * Le test correspondant échouera avec 500 jusqu'à correction du contrôleur.
 */
final class ParticipantControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/participants
    // =========================================================

    public function testGetParticipants_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/participants');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('totalPages', $data);
    }

    public function testGetParticipants_withPagination_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/participants?page=1');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetParticipants_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request('GET', '/api/participants');

        $this->assertResponseStatusCodeSame(403);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testGetParticipants_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/participants');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // GET /api/participants/{id}
    // =========================================================

    public function testGetParticipantById_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstParticipantId();

        $client->request('GET', '/api/participants/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetParticipantById_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/participants/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testGetParticipantById_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstParticipantId();

        $client->request('GET', '/api/participants/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testGetParticipantById_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/participants/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/participants
    // =========================================================

    public function testCreateParticipant_asAdmin_returns201(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'POST',
            '/api/participants',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'  => 'Nouveau Participant',
                'email' => 'participant_' . uniqid() . '@test.com',
                'job'   => 'Développeur',
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateParticipant_withInvalidEmail_returns400(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'POST',
            '/api/participants',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'  => 'Test',
                'email' => 'email-invalide',   // ne respecte pas @Assert\Email
                'job'   => 'Testeur',
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testCreateParticipant_withMissingName_returns400(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'POST',
            '/api/participants',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => 'test_' . uniqid() . '@test.com',
                'job'   => 'Testeur',
                // "name" absent — NotBlank
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testCreateParticipant_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request(
            'POST',
            '/api/participants',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Test', 'email' => 'x@x.com', 'job' => 'X'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateParticipant_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/participants',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'Test', 'email' => 'x@x.com', 'job' => 'X'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // PUT /api/participants/{id}
    // =========================================================

    /**
     * @note Ce test est susceptible de retourner 500 à cause d'un bug dans
     *       ParticipantController::updateParticipant où $validator n'est pas
     *       injecté dans la signature de méthode.
     */
    public function testUpdateParticipant_asAdmin_returns204(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstParticipantId();

        $client->request(
            'PUT',
            '/api/participants/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'  => 'Participant Modifié',
                'email' => 'jean_apprenant_modifie@mail.com',
                'job'   => 'Conseiller senior',
            ])
        );

        $this->assertResponseStatusCodeSame(204);
    }

    public function testUpdateParticipant_withInvalidEmail_returns400(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstParticipantId();

        $client->request(
            'PUT',
            '/api/participants/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'  => 'Test',
                'email' => 'email-invalide',
                'job'   => 'Testeur',
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testUpdateParticipant_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'PUT',
            '/api/participants/999999',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'X', 'email' => 'x@x.com', 'job' => 'X'])
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testUpdateParticipant_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstParticipantId();

        $client->request(
            'PUT',
            '/api/participants/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['name' => 'X', 'email' => 'x@x.com', 'job' => 'X'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    // =========================================================
    // DELETE /api/participants/{id}
    // =========================================================

    public function testDeleteParticipant_asAdmin_returns204(): void
    {
        // Créer un participant temporaire pour la suppression
        $client = $this->getAdminClient();
        $uniqueEmail = 'delete_participant_' . uniqid() . '@test.com';

        $client->request(
            'POST',
            '/api/participants',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name'  => 'À Supprimer',
                'email' => $uniqueEmail,
                'job'   => 'Testeur',
            ])
        );
        $this->assertResponseStatusCodeSame(201);

        $repo        = static::getContainer()->get(ParticipantRepository::class);
        $participant = $repo->findOneBy(['email' => $uniqueEmail]);
        $this->assertNotNull($participant, 'Participant créé introuvable en base');

        $client->request('DELETE', '/api/participants/' . $participant->getId());

        $this->assertResponseStatusCodeSame(204);
    }

    public function testDeleteParticipant_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('DELETE', '/api/participants/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteParticipant_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstParticipantId();

        $client->request('DELETE', '/api/participants/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDeleteParticipant_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/participants/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // Helper
    // =========================================================

    private function getFirstParticipantId(): int
    {
        $repo        = static::getContainer()->get(ParticipantRepository::class);
        $participant = $repo->findOneBy([]);

        if (!$participant) {
            throw new \RuntimeException('Aucun participant en base de test. Lance les fixtures.');
        }

        return $participant->getId();
    }
}
