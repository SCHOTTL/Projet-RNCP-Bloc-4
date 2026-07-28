<?php

namespace App\Tests\Controller;

use App\Repository\FormateurRepository;

/**
 * Tests pour FormateurController.
 *
 * Routes couvertes :
 *   GET    /api/formateurs           (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   GET    /api/formateurs/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *   POST   /api/formateurs           (ROLE_ADMIN | ROLE_SUPER_ADMIN) — création
 *   POST   /api/formateurs/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN) — mise à jour
 *   DELETE /api/formateurs/{id}      (ROLE_ADMIN | ROLE_SUPER_ADMIN)
 *
 * Note : les requêtes d'écriture utilisent multipart/form-data (pas JSON).
 */
final class FormateurControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/formateurs
    // =========================================================

    public function testGetFormateurs_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/formateurs');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('totalPages', $data);
    }

    public function testGetFormateurs_withPagination_returns200(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/formateurs?page=1');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetFormateurs_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request('GET', '/api/formateurs');

        $this->assertResponseStatusCodeSame(403);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testGetFormateurs_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/formateurs');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // GET /api/formateurs/{id}
    // =========================================================

    public function testGetFormateurById_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstFormateurId();

        $client->request('GET', '/api/formateurs/' . $id);

        $this->assertResponseStatusCodeSame(200);
    }

    public function testGetFormateurById_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/formateurs/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testGetFormateurById_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstFormateurId();

        $client->request('GET', '/api/formateurs/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testGetFormateurById_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/formateurs/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/formateurs — création
    // =========================================================

    public function testCreateFormateur_asAdmin_returns201(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'POST',
            '/api/formateurs',
            [
                'firstname'  => 'Marie',
                'lastname'   => 'Formatrice',
                'email'      => 'marie_' . uniqid() . '@formation.com',
                'phone'      => '0612345678',
                'type'       => 'interne',
                'sIRENSIRET' => '123456789',
                'legalInfos' => 'Auto-entrepreneur',
                'nda'        => 'NDA-2025',
            ]
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateFormateur_withInvalidEmail_returns400(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'POST',
            '/api/formateurs',
            [
                'firstname'  => 'Marie',
                'lastname'   => 'Formatrice',
                'email'      => 'email-invalide',   // ne respecte pas @Assert\Email
                'phone'      => '0612345678',
                'type'       => 'interne',
                'sIRENSIRET' => '123456789',
            ]
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testCreateFormateur_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request(
            'POST',
            '/api/formateurs',
            ['firstname' => 'X', 'lastname' => 'X', 'email' => 'x@x.com']
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateFormateur_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/formateurs',
            ['firstname' => 'X', 'email' => 'x@x.com']
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/formateurs/{id} — mise à jour
    // =========================================================

    public function testUpdateFormateur_asAdmin_returns200(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstFormateurId();

        $client->request(
            'POST',
            '/api/formateurs/' . $id,
            [
                'firstname'  => 'Jean Modifié',
                'lastname'   => 'Formateur',
                'email'      => 'jeanformateur@mail.com',
                'phone'      => '123456789',
                'type'       => 'interne',
                'sIRENSIRET' => '123456789',
                'legalInfos' => 'Legal Infos',
                'nda'        => 'NDA',
            ]
        );

        $this->assertResponseStatusCodeSame(200);
    }

    public function testUpdateFormateur_withInvalidEmail_returns400(): void
    {
        $client = $this->getAdminClient();
        $id     = $this->getFirstFormateurId();

        $client->request(
            'POST',
            '/api/formateurs/' . $id,
            [
                'firstname'  => 'Jean',
                'lastname'   => 'Formateur',
                'email'      => 'email-invalide',
                'phone'      => '123456789',
                'type'       => 'interne',
                'sIRENSIRET' => '123456789',
                'legalInfos' => 'Legal',
                'nda'        => 'NDA',
            ]
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testUpdateFormateur_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        // Symfony renvoie 404 via EntityValueResolver si l'entité n'existe pas
        $client->request(
            'POST',
            '/api/formateurs/999999',
            [
                'firstname'  => 'X',
                'lastname'   => 'X',
                'email'      => 'x@x.com',
                'phone'      => '0600000000',
                'type'       => 'interne',
                'sIRENSIRET' => '123456789',
            ]
        );

        $this->assertResponseStatusCodeSame(404);
    }

    public function testUpdateFormateur_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstFormateurId();

        $client->request(
            'POST',
            '/api/formateurs/' . $id,
            ['firstname' => 'X', 'email' => 'jeanformateur@mail.com']
        );

        $this->assertResponseStatusCodeSame(403);
    }

    // =========================================================
    // DELETE /api/formateurs/{id}
    // =========================================================

    public function testDeleteFormateur_asAdmin_returns204(): void
    {
        // Créer un formateur sans lien avec une formation pour éviter la contrainte FK
        $client      = $this->getAdminClient();
        $uniqueEmail = 'delete_form_' . uniqid() . '@test.com';

        $client->request(
            'POST',
            '/api/formateurs',
            [
                'firstname'  => 'ToDelete',
                'lastname'   => 'FormTest',
                'email'      => $uniqueEmail,
                'phone'      => '0600000001',
                'type'       => 'externe',
                'sIRENSIRET' => '999999999',
                'legalInfos' => 'N/A',
                'nda'        => 'N/A',
            ]
        );
        $this->assertResponseStatusCodeSame(201);

        $repo      = static::getContainer()->get(FormateurRepository::class);
        $formateur = $repo->findOneBy(['email' => $uniqueEmail]);
        $this->assertNotNull($formateur, 'Le formateur créé est introuvable en base');

        $client->request('DELETE', '/api/formateurs/' . $formateur->getId());

        $this->assertResponseStatusCodeSame(204);
    }

    public function testDeleteFormateur_notFound_returns404(): void
    {
        $client = $this->getAdminClient();
        $client->request('DELETE', '/api/formateurs/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteFormateur_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $id     = $this->getFirstFormateurId();

        $client->request('DELETE', '/api/formateurs/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDeleteFormateur_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/formateurs/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // Helper
    // =========================================================

    private function getFirstFormateurId(): int
    {
        $repo      = static::getContainer()->get(FormateurRepository::class);
        $formateur = $repo->findOneBy(['email' => 'jeanformateur@mail.com'])
            ?? $repo->findOneBy([]);

        if (!$formateur) {
            throw new \RuntimeException('Aucun formateur en base de test. Lance les fixtures.');
        }

        return $formateur->getId();
    }
}
