<?php

namespace App\Tests\Controller;

use App\Entity\Convention;
use App\Repository\ConventionRepository;
use App\Repository\SeanceRepository;

/**
 * Tests pour SeanceController.
 *
 * Routes couvertes :
 *   GET    /api/seances           (IS_AUTHENTICATED_FULLY — tous les utilisateurs connectés)
 *   GET    /api/seances/{id}      (IS_AUTHENTICATED_FULLY)
 *   POST   /api/seances           (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   PUT    /api/seances/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   DELETE /api/seances/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 */
final class SeanceControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/seances
    // =========================================================

    public function testGetSeances_asFormateur_returns200(): void
    {
        // GET est accessible à tout utilisateur authentifié (IS_AUTHENTICATED_FULLY)
        $client = $this->getFormateurClient();
        $client->request('GET', '/api/seances');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetSeances_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/seances');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetSeances_withPagination_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/seances?page=1');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetSeances_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/seances');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // GET /api/seances/{id}
    // =========================================================

    public function testGetSeanceById_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstSeanceId();

        $client->request('GET', '/api/seances/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetSeanceById_asFormateur_returns200(): void
    {
        // Tout utilisateur authentifié peut accéder à une séance par ID
        $client = $this->getFormateurClient();
        $id     = $this->getFirstSeanceId();

        $client->request('GET', '/api/seances/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetSeanceById_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/seances/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testGetSeanceById_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/seances/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/seances
    // =========================================================

    public function testCreateSeance_asAdmin_returns201(): void
    {
        $client      = $this->getAdminClient();
        $conventionId = $this->getFirstConventionId();

        $client->request(
            'POST',
            '/api/seances',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'date'        => '2025-09-15',
                'contract_id' => $conventionId,
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateSeance_withoutDate_returns400(): void
    {
        $client = $this->getAdminClient();
        // Pas de "date" → @Assert\NotNull devrait renvoyer 400
        $client->request(
            'POST',
            '/api/seances',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'contract_id' => $this->getFirstConventionId(),
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testCreateSeance_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request(
            'POST',
            '/api/seances',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['date' => '2025-09-15'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateSeance_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/seances',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['date' => '2025-09-15'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // PUT /api/seances/{id}
    // =========================================================

    public function testUpdateSeance_asAdmin_returns204(): void
    {
        // Créer une séance temporaire pour la mise à jour
        $client       = $this->getAdminClient();
        $conventionId = $this->getFirstConventionId();

        $client->request(
            'POST',
            '/api/seances',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'date'        => '2025-10-01',
                'contract_id' => $conventionId,
            ])
        );
        $this->assertResponseStatusCodeSame(201);

        $repo   = static::getContainer()->get(SeanceRepository::class);
        $seances = $repo->findBy([], ['id' => 'DESC'], 1);
        $this->assertNotEmpty($seances);
        $seanceId = $seances[0]->getId();

        $client->request(
            'PUT',
            '/api/seances/' . $seanceId,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'date'        => '2025-10-15',
                'contract_id' => $conventionId,
            ])
        );

        $this->assertResponseStatusCodeSame(204);
    }

    public function testUpdateSeance_withOnlyContractId_returns204(): void
    {
        // Teste la branche où date est absent mais contract_id est présent
        $client       = $this->getAdminClient();
        $conventionId = $this->getFirstConventionId();
        $seanceId     = $this->getFirstSeanceId();

        $client->request(
            'PUT',
            '/api/seances/' . $seanceId,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['contract_id' => $conventionId])
        );

        $this->assertResponseStatusCodeSame(204);
    }

    public function testUpdateSeance_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        // EntityValueResolver renvoie 404 si la Seance n'existe pas
        $client->request(
            'PUT',
            '/api/seances/999999',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['date' => '2025-10-15'])
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testUpdateSeance_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstSeanceId();

        $client->request(
            'PUT',
            '/api/seances/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['date' => '2025-10-15'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    // =========================================================
    // DELETE /api/seances/{id}
    // =========================================================

    public function testDeleteSeance_asAdmin_returns204(): void
    {
        // Créer une séance temporaire pour la supprimer
        $client       = $this->getAdminClient();
        $conventionId = $this->getFirstConventionId();

        $client->request(
            'POST',
            '/api/seances',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'date'        => '2025-11-01',
                'contract_id' => $conventionId,
            ])
        );
        $this->assertResponseStatusCodeSame(201);

        $repo    = static::getContainer()->get(SeanceRepository::class);
        $seances = $repo->findBy([], ['id' => 'DESC'], 1);
        $this->assertNotEmpty($seances);
        $seanceId = $seances[0]->getId();

        $client->request('DELETE', '/api/seances/' . $seanceId);

        $this->assertResponseStatusCodeSame(204);
    }

    public function testDeleteSeance_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('DELETE', '/api/seances/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteSeance_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstSeanceId();

        $client->request('DELETE', '/api/seances/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDeleteSeance_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/seances/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // Helpers
    // =========================================================

    private function getFirstSeanceId(): int
    {
        $repo   = static::getContainer()->get(SeanceRepository::class);
        $seance = $repo->findOneBy([]);

        if (!$seance) {
            throw new \RuntimeException('Aucune séance en base de test. Lance les fixtures.');
        }

        return $seance->getId();
    }

    private function getFirstConventionId(): int
    {
        $repo       = static::getContainer()->get(ConventionRepository::class);
        $convention = $repo->findOneBy([]);

        if (!$convention) {
            throw new \RuntimeException('Aucune convention en base de test. Lance les fixtures.');
        }

        return $convention->getId();
    }
}
