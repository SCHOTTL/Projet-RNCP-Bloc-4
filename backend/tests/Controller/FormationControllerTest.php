<?php

namespace App\Tests\Controller;

use App\Repository\FormationRepository;
use App\Repository\FormateurRepository;

/**
 * Tests pour FormationController.
 *
 * Routes couvertes :
 *   GET    /api/formations           (ROLE_ADMIN | ROLE_SUPER_ADMIN | ROLE_FORMATEUR)
 *   GET    /api/formations/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN | ROLE_FORMATEUR)
 *   POST   /api/formations           (ROLE_ADMIN | ROLE_SUPER_ADMIN) — création
 *   POST   /api/formations/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN) — mise à jour
 *   DELETE /api/formations/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *
 * Note : création et mise à jour génèrent un PDF via PdfGeneratorService.
 * Le répertoire uploads doit être accessible en écriture dans l'environnement de test.
 */
final class FormationControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/formations
    // =========================================================

    public function testGetFormations_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/formations');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('totalPages', $data);
    }

    public function testGetFormations_withPagination_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/formations?page=1');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetFormations_asFormateur_returns200(): void
    {
        $client = $this->getFormateurClient();
        $client->request('GET', '/api/formations');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('totalPages', $data);
    }

    public function testGetFormations_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/formations');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // GET /api/formations/{id}
    // =========================================================

    public function testGetFormationById_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstFormationId();

        $client->request('GET', '/api/formations/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetFormationById_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/formations/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testGetFormationById_asFormateur_returns200(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstFormationId();

        $client->request('GET', '/api/formations/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetFormationById_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/formations/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/formations — création
    // =========================================================

    public function testCreateFormation_asAdmin_returns201(): void
    {
        $client     = $this->getAdminClient();
        $trainerId  = $this->getFirstFormateurId();

        $client->request(
            'POST',
            '/api/formations',
            [
                'name'                  => 'Formation Test ' . uniqid(),
                'globalObjective'       => 'Objectif global de test',
                'educationalObjective'  => 'Objectif pédagogique de test',
                'program'               => 'Programme : module A, module B',
                'duration'              => 8,
                'prerequisites'         => 'Aucun prérequis',
                'participants'          => 10,
                'horaires'              => '9h-17h',
                'status'                => 'true',
                'publicVise'            => 'Développeurs',
                'rythm'                 => 'discontinu',
                'place'                 => '1 rue de la Formation',
                'price'                 => 500,
                'minParticipants'       => 3,
                'contact'               => 'contact@test.com',
                'trainer'               => $trainerId,
            ]
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateFormation_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request('POST', '/api/formations', ['name' => 'Test']);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateFormation_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/formations', ['name' => 'Test']);

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/formations/{id} — mise à jour
    // =========================================================

    public function testUpdateFormation_asAdmin_returns204(): void
    {
        $client    = $this->getAdminClient();
        $id        = $this->getFirstFormationId();
        $trainerId = $this->getFirstFormateurId();

        $client->request(
            'POST',
            '/api/formations/' . $id,
            [
                'name'                  => 'Formation Mise à Jour',
                'globalObjective'       => 'Objectif modifié',
                'educationalObjective'  => 'Pédagogie modifiée',
                'program'               => 'Programme modifié',
                'duration'              => 10,
                'prerequisites'         => 'Prérequis modifiés',
                'participants'          => 4,
                'horaires'              => '9h/17h',
                'status'                => 'true',
                'publicVise'            => 'Conseillers',
                'rythm'                 => 'continu',
                'place'                 => '2 rue de la Formation',
                'price'                 => 200,
                'minParticipants'       => 1,
                'contact'               => 'TEST!',
                'trainer'               => $trainerId,
            ]
        );

        $this->assertResponseStatusCodeSame(204);
    }

    public function testUpdateFormation_notFound_returns404(): void
    {
        $client    = $this->getAdminClient();
        $trainerId = $this->getFirstFormateurId();

        // EntityValueResolver renvoie 404 si la Formation n'existe pas
        $client->request(
            'POST',
            '/api/formations/999999',
            [
                'name'                 => 'X',
                'globalObjective'      => 'X',
                'educationalObjective' => 'X',
                'program'              => 'X',
                'duration'             => 1,
                'prerequisites'        => 'X',
                'participants'         => 1,
                'horaires'             => 'X',
                'status'               => 'true',
                'publicVise'           => 'X',
                'rythm'                => 'X',
                'place'                => 'X',
                'price'                => 1,
                'minParticipants'      => 1,
                'contact'              => 'X',
                'trainer'              => $trainerId,
            ]
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testUpdateFormation_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstFormationId();

        $client->request('POST', '/api/formations/' . $id, ['name' => 'X']);

        $this->assertResponseStatusCodeSame(403);
    }

    // =========================================================
    // DELETE /api/formations/{id}
    // =========================================================

    public function testDeleteFormation_asAdmin_returns204(): void
    {
        // Créer une formation temporaire pour la supprimer sans altérer les fixtures
        $client    = $this->getAdminClient();
        $trainerId = $this->getFirstFormateurId();

        $client->request(
            'POST',
            '/api/formations',
            [
                'name'                  => 'Formation À Supprimer ' . uniqid(),
                'globalObjective'       => 'Supprimer',
                'educationalObjective'  => 'Supprimer',
                'program'               => 'Supprimer',
                'duration'              => 1,
                'prerequisites'         => 'Aucun',
                'participants'          => 1,
                'horaires'              => '9h-17h',
                'status'                => 'true',
                'publicVise'            => 'Test',
                'rythm'                 => 'continu',
                'place'                 => 'Test',
                'price'                 => 100,
                'minParticipants'       => 1,
                'contact'               => 'test@test.com',
                'trainer'               => $trainerId,
            ]
        );
        $this->assertResponseStatusCodeSame(201, 'La création de formation pour le test delete a échoué');

        // Récupération de la dernière formation créée (order by id desc)
        $repo      = static::getContainer()->get(FormationRepository::class);
        $formations = $repo->findBy([], ['id' => 'DESC'], 1);
        $this->assertNotEmpty($formations);
        $newFormation = $formations[0];

        $client->request('DELETE', '/api/formations/' . $newFormation->getId());

        $this->assertResponseStatusCodeSame(204);
    }

    public function testDeleteFormation_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('DELETE', '/api/formations/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteFormation_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstFormationId();

        $client->request('DELETE', '/api/formations/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDeleteFormation_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/formations/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // Helpers
    // =========================================================

    private function getFirstFormationId(): int
    {
        $repo      = static::getContainer()->get(FormationRepository::class);
        $formation = $repo->findOneBy([]);

        if (!$formation) {
            throw new \RuntimeException('Aucune formation en base de test. Lance les fixtures.');
        }

        return $formation->getId();
    }

    private function getFirstFormateurId(): int
    {
        $repo      = static::getContainer()->get(FormateurRepository::class);
        $formateur = $repo->findOneBy([]);

        if (!$formateur) {
            throw new \RuntimeException('Aucun formateur en base de test. Lance les fixtures.');
        }

        return $formateur->getId();
    }
}
