<?php

namespace App\Tests\Controller;

use App\Entity\Convention;
use App\Repository\ClientRepository;
use App\Repository\ConventionRepository;
use App\Repository\FormationRepository;
use App\Service\GoogleDriveService;

/**
 * Tests pour ConventionController.
 *
 * Routes couvertes :
 *   GET    /api/conventions           (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   GET    /api/conventions/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   POST   /api/conventions           (ROLE_ADMIN | ROLE_SUPER_ADMIN) — création avec email + PDF
 *   PUT    /api/conventions/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   DELETE /api/conventions/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *
 * Prérequis :
 *   - Fixtures chargées (client + formation en base)
 *   - MAILER_DSN=null://null dans .env.test
 *   - Répertoire uploads accessible en écriture
 */
final class ConventionControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/conventions
    // =========================================================

    public function testGetConventions_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/conventions');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('totalPages', $data);
    }

    public function testGetConventions_withPagination_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/conventions?page=1');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetConventions_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request('GET', '/api/conventions');

        $this->assertResponseStatusCodeSame(403);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testGetConventions_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/conventions');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // GET /api/conventions/{id}
    // =========================================================

    public function testGetConventionById_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstConventionId();

        $client->request('GET', '/api/conventions/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetConventionById_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/conventions/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testGetConventionById_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstConventionId();

        $client->request('GET', '/api/conventions/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testGetConventionById_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/conventions/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/conventions — création
    // =========================================================

    public function testCreateConvention_asAdmin_returns201(): void
    {
        $client     = $this->getAdminClient();
        $clientId   = $this->getFirstClientId();
        $formationId = $this->getFirstFormationId();

        // Drive mock nécessaire : le vrai service requiert des credentials absents en test
        $client->disableReboot();
        $driveMock = $this->createMock(GoogleDriveService::class);
        $driveMock->method('createConventionFolder')->willReturn('test-folder-id');
        $driveMock->method('uploadFile')->willReturn('fake-file-id');
        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $client->request(
            'POST',
            '/api/conventions',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'client_id'           => $clientId,
                'training_program_id' => $formationId,
                'rythm'               => 'discontinu',
                'participants'        => [
                    [
                        'name'  => 'Participant Test',
                        'email' => 'participant_conv_' . uniqid() . '@test.com',
                        'job'   => 'Testeur',
                    ],
                ],
                'dates' => ['2025-09-10', '2025-09-17'],
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateConvention_withInvalidClientId_returns400(): void
    {
        $client      = $this->getAdminClient();
        $formationId = $this->getFirstFormationId();

        $client->disableReboot();
        $driveMock = $this->createMock(GoogleDriveService::class);
        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $client->request(
            'POST',
            '/api/conventions',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'client_id'           => 999999,    // client inexistant
                'training_program_id' => $formationId,
                'rythm'               => 'continu',
                'participants'        => [
                    ['name' => 'Test', 'email' => 'test@test.com', 'job' => 'X'],
                ],
                'dates' => ['2025-09-10'],
            ])
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testCreateConvention_withInvalidFormationId_returns400(): void
    {
        $client   = $this->getAdminClient();
        $clientId = $this->getFirstClientId();

        $client->disableReboot();
        $driveMock = $this->createMock(GoogleDriveService::class);
        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $client->request(
            'POST',
            '/api/conventions',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'client_id'           => $clientId,
                'training_program_id' => 999999,    // formation inexistante
                'rythm'               => 'continu',
                'participants'        => [
                    ['name' => 'Test', 'email' => 'test@test.com', 'job' => 'X'],
                ],
                'dates' => ['2025-09-10'],
            ])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testCreateConvention_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();

        $client->disableReboot();
        $driveMock = $this->createMock(GoogleDriveService::class);
        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $client->request(
            'POST',
            '/api/conventions',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['client_id' => 1, 'training_program_id' => 1])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateConvention_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/conventions',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['client_id' => 1, 'training_program_id' => 1])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // PUT /api/conventions/{id}
    // =========================================================

    public function testUpdateConvention_asAdmin_returns204(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstConventionId();

        $client->request(
            'PUT',
            '/api/conventions/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'rythm'    => 'continu',
                'sessions' => 2,
            ])
        );

        $this->assertResponseStatusCodeSame(204);
    }

    public function testUpdateConvention_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        // EntityValueResolver renvoie 404 si la Convention n'existe pas
        $client->request(
            'PUT',
            '/api/conventions/999999',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['rythm' => 'continu'])
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testUpdateConvention_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstConventionId();

        $client->request(
            'PUT',
            '/api/conventions/' . $id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['rythm' => 'continu'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    // =========================================================
    // DELETE /api/conventions/{id}
    // =========================================================

    public function testDeleteConvention_asAdmin_returns204(): void
    {
        // getAdminClient() doit être appelé EN PREMIER pour booter le kernel via createClient()
        // avant tout appel à static::getContainer()
        $client = $this->getAdminClient();

        $em          = static::getContainer()->get('doctrine.orm.entity_manager');
        $clientRepo  = static::getContainer()->get(ClientRepository::class);
        $formRepo    = static::getContainer()->get(FormationRepository::class);

        $clientEntity    = $clientRepo->findOneBy([]);
        $formationEntity = $formRepo->findOneBy([]);

        $this->assertNotNull($clientEntity,    'Aucun client en base pour le test delete convention');
        $this->assertNotNull($formationEntity, 'Aucune formation en base pour le test delete convention');

        $convention = new Convention();
        $convention->setClientId($clientEntity);
        $convention->setTrainingProgramId($formationEntity);
        $convention->setRythm('continu');
        $convention->setParticpants(0);
        $convention->setSessions(0);
        $em->persist($convention);
        $em->flush();
        $convId = $convention->getId();

        $client->request('DELETE', '/api/conventions/' . $convId);

        $this->assertResponseStatusCodeSame(204);
    }

    public function testDeleteConvention_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('DELETE', '/api/conventions/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteConvention_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstConventionId();

        $client->request('DELETE', '/api/conventions/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDeleteConvention_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/conventions/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/conventions — intégration Google Drive
    //
    // GoogleDriveService est mocké dans le container Symfony pour éviter
    // tout appel réseau réel. On vérifie que le controller appelle bien
    // les bonnes méthodes selon l'état des données (fiche / CV).
    // =========================================================

    public function testCreateConvention_driveCreatesFolderAndUploadsConvention(): void
    {
        $browserClient = $this->getAdminClient();
        $clientId      = $this->getFirstClientId();
        $formationId   = $this->getFirstFormationId();

        $browserClient->disableReboot();
        $driveMock = $this->createMock(GoogleDriveService::class);
        $driveMock->expects($this->once())
            ->method('createConventionFolder')
            ->willReturn('test-folder-id');
        $driveMock->expects($this->atLeastOnce())
            ->method('uploadFile')
            ->willReturn('fake-drive-file-id');

        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $browserClient->request('POST', '/api/conventions', [], [], ['CONTENT_TYPE' => 'application/json'],
            $this->buildConventionPayload($clientId, $formationId));

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateConvention_driveCreateFolderThrows_returns500(): void
    {
        $browserClient = $this->getAdminClient();
        $browserClient->disableReboot();

        $driveMock = $this->createMock(GoogleDriveService::class);
        $driveMock->method('createConventionFolder')
            ->willThrowException(new \RuntimeException('Google Drive connexion impossible'));

        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $browserClient->request('POST', '/api/conventions', [], [], ['CONTENT_TYPE' => 'application/json'],
            $this->buildConventionPayload($this->getFirstClientId(), $this->getFirstFormationId()));

        $this->assertResponseStatusCodeSame(500);
    }

    public function testCreateConvention_driveUploadFileThrows_returns500(): void
    {
        $browserClient = $this->getAdminClient();
        $browserClient->disableReboot();

        $driveMock = $this->createMock(GoogleDriveService::class);
        $driveMock->method('createConventionFolder')->willReturn('test-folder-id');
        $driveMock->method('uploadFile')
            ->willThrowException(new \RuntimeException('Échec upload Drive'));

        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $browserClient->request('POST', '/api/conventions', [], [], ['CONTENT_TYPE' => 'application/json'],
            $this->buildConventionPayload($this->getFirstClientId(), $this->getFirstFormationId()));

        $this->assertResponseStatusCodeSame(500);
    }

    public function testCreateConvention_ficheExistsOnDisk_ficheUploadedToDrive(): void
    {
        $browserClient = $this->getAdminClient();
        $browserClient->disableReboot();
        $em            = static::getContainer()->get('doctrine.orm.entity_manager');
        $uploadsDir    = (string) static::getContainer()->getParameter('uploads_directory');

        $formation = static::getContainer()->get(FormationRepository::class)->findOneBy([]);
        $this->assertNotNull($formation, 'La fixture doit contenir une formation.');

        // La fixture génère un vrai fichier fiche — on vérifie qu'il est présent
        $ficheName = $formation->getTrainingProgramFile();
        $fichePath = $uploadsDir . '/' . $ficheName;
        if (!$ficheName || $ficheName === 'default' || !file_exists($fichePath)) {
            $this->markTestSkipped('Aucun fichier fiche disponible dans uploads pour ce test.');
        }

        $uploadedNames = [];
        $driveMock     = $this->createMock(GoogleDriveService::class);
        $driveMock->method('createConventionFolder')->willReturn('folder-id');
        $driveMock->method('uploadFile')
            ->willReturnCallback(function (string $p, string $name) use (&$uploadedNames): string {
                $uploadedNames[] = $name;
                return 'fake-id';
            });

        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $browserClient->request('POST', '/api/conventions', [], [], ['CONTENT_TYPE' => 'application/json'],
            $this->buildConventionPayload($this->getFirstClientId(), $formation->getId() ?? 1));

        $this->assertResponseStatusCodeSame(201);
        $this->assertContains('convention.pdf', $uploadedNames,
            'La convention PDF doit toujours être uploadée sur Drive.');
        $this->assertContains('fiche_formation.pdf', $uploadedNames,
            'La fiche de formation doit être uploadée quand le fichier existe sur le disque.');
    }

    public function testCreateConvention_ficheIsDefault_ficheNotUploadedToDrive(): void
    {
        $browserClient = $this->getAdminClient();
        $browserClient->disableReboot();
        $em            = static::getContainer()->get('doctrine.orm.entity_manager');

        $formation     = static::getContainer()->get(FormationRepository::class)->findOneBy([]);
        $this->assertNotNull($formation);
        $originalFiche = $formation->getTrainingProgramFile();
        $formation->setTrainingProgramFile('default');
        $em->flush();

        try {
            $uploadedNames = [];
            $driveMock     = $this->createMock(GoogleDriveService::class);
            $driveMock->method('createConventionFolder')->willReturn('folder-id');
            $driveMock->method('uploadFile')
                ->willReturnCallback(function (string $p, string $name) use (&$uploadedNames): string {
                    $uploadedNames[] = $name;
                    return 'fake-id';
                });

            static::getContainer()->set(GoogleDriveService::class, $driveMock);

            $browserClient->request('POST', '/api/conventions', [], [], ['CONTENT_TYPE' => 'application/json'],
                $this->buildConventionPayload($this->getFirstClientId(), $formation->getId() ?? 1));

            $this->assertResponseStatusCodeSame(201);
            $this->assertNotContains('fiche_formation.pdf', $uploadedNames,
                'La fiche "default" ne doit pas être uploadée sur Drive.');
        } finally {
            $formation->setTrainingProgramFile($originalFiche);
            $em->flush();
        }
    }

    public function testCreateConvention_trainerHasCvOnDisk_cvUploadedToDrive(): void
    {
        $browserClient = $this->getAdminClient();
        $browserClient->disableReboot();
        $em            = static::getContainer()->get('doctrine.orm.entity_manager');
        $uploadsDir    = (string) static::getContainer()->getParameter('uploads_directory');

        $formation = static::getContainer()->get(FormationRepository::class)->findOneBy([]);
        $this->assertNotNull($formation);
        $trainer = $formation->getTrainer();
        $this->assertNotNull($trainer, 'La fixture doit avoir un formateur assigné à la formation.');

        // Créer un faux fichier CV dans uploads
        $cvFile = 'test_cv_' . uniqid() . '.pdf';
        file_put_contents($uploadsDir . '/' . $cvFile, '%PDF-1.4 fake cv content');
        $trainer->setCV($cvFile);
        $em->flush();

        try {
            $uploadedNames = [];
            $driveMock     = $this->createMock(GoogleDriveService::class);
            $driveMock->method('createConventionFolder')->willReturn('folder-id');
            $driveMock->method('uploadFile')
                ->willReturnCallback(function (string $p, string $name) use (&$uploadedNames): string {
                    $uploadedNames[] = $name;
                    return 'fake-id';
                });

            static::getContainer()->set(GoogleDriveService::class, $driveMock);

            $browserClient->request('POST', '/api/conventions', [], [], ['CONTENT_TYPE' => 'application/json'],
                $this->buildConventionPayload($this->getFirstClientId(), $formation->getId() ?? 1));

            $this->assertResponseStatusCodeSame(201);
            $this->assertContains('cv_formateur.pdf', $uploadedNames,
                'Le CV du formateur doit être uploadé sur Drive quand le fichier existe.');
        } finally {
            // setCV() n'accepte pas null — on passe par DBAL pour restaurer
            $em->getConnection()->executeStatement(
                'UPDATE formateur SET cv = NULL WHERE id = :id',
                ['id' => $trainer->getId()]
            );
            $em->clear();
            @unlink($uploadsDir . '/' . $cvFile);
        }
    }

    public function testCreateConvention_trainerHasNoCv_cvNotUploadedToDrive(): void
    {
        $browserClient = $this->getAdminClient();
        $browserClient->disableReboot();

        // La fixture crée un formateur sans CV (null) — on vérifie que rien n'est uploadé pour le CV
        $uploadedNames = [];
        $driveMock     = $this->createMock(GoogleDriveService::class);
        $driveMock->method('createConventionFolder')->willReturn('folder-id');
        $driveMock->method('uploadFile')
            ->willReturnCallback(function (string $p, string $name) use (&$uploadedNames): string {
                $uploadedNames[] = $name;
                return 'fake-id';
            });

        static::getContainer()->set(GoogleDriveService::class, $driveMock);

        $browserClient->request('POST', '/api/conventions', [], [], ['CONTENT_TYPE' => 'application/json'],
            $this->buildConventionPayload($this->getFirstClientId(), $this->getFirstFormationId()));

        $this->assertResponseStatusCodeSame(201);
        $this->assertNotContains('cv_formateur.pdf', $uploadedNames,
            'Aucun CV ne doit être uploadé quand le formateur n\'en a pas.');
    }

    // =========================================================
    // Helpers
    // =========================================================

    private function getFirstConventionId(): int
    {
        $repo       = static::getContainer()->get(ConventionRepository::class);
        $convention = $repo->findOneBy([]);

        if (!$convention) {
            throw new \RuntimeException('Aucune convention en base de test. Lance les fixtures.');
        }

        return $convention->getId();
    }

    private function getFirstClientId(): int
    {
        $repo   = static::getContainer()->get(ClientRepository::class);
        $entity = $repo->findOneBy([]);

        if (!$entity) {
            throw new \RuntimeException('Aucun client en base de test. Lance les fixtures.');
        }

        return $entity->getId();
    }

    private function getFirstFormationId(): int
    {
        $repo   = static::getContainer()->get(FormationRepository::class);
        $entity = $repo->findOneBy([]);

        if (!$entity) {
            throw new \RuntimeException('Aucune formation en base de test. Lance les fixtures.');
        }

        return $entity->getId();
    }

    private function buildConventionPayload(int $clientId, int $formationId): string
    {
        return (string) json_encode([
            'client_id'           => $clientId,
            'training_program_id' => $formationId,
            'rythm'               => 'discontinu',
            'participants'        => [
                ['name' => 'Test Drive', 'email' => 'testdrive_' . uniqid() . '@test.com', 'job' => 'Testeur'],
            ],
            'dates' => ['2025-10-01'],
        ]);
    }
}
