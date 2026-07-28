<?php

namespace App\Tests\Controller;

/**
 * Tests pour DashboardController.
 *
 * Routes couvertes :
 *   GET /api/dashboard  (IS_AUTHENTICATED_FULLY)
 *
 * Comportement selon le rôle :
 *   - ROLE_FORMATEUR : reçoit uniquement "seances_par_mois"
 *   - ROLE_ADMIN / ROLE_SUPER_ADMIN : reçoit en plus les totaux (conventions, formations, formateurs, clients)
 */
final class DashboardControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/dashboard
    // =========================================================

    public function testDashboard_asFormateur_returns200WithBaseDataOnly(): void
    {
        $client = $this->getFormateurClient();
        $client->request('GET', '/api/dashboard');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);

        // Tous les utilisateurs authentifiés voient les séances par mois
        $this->assertArrayHasKey('seances_par_mois', $data);
        $this->assertIsArray($data['seances_par_mois']);
        $this->assertCount(12, $data['seances_par_mois'], 'Le tableau doit contenir 12 mois');

        // Le formateur ne voit PAS les totaux réservés aux admins
        $this->assertArrayNotHasKey('total_conventions', $data);
        $this->assertArrayNotHasKey('total_formations', $data);
        $this->assertArrayNotHasKey('total_formateurs', $data);
        $this->assertArrayNotHasKey('total_clients', $data);
    }

    public function testDashboard_asAdmin_returns200WithFullData(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/dashboard');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('seances_par_mois', $data);
        $this->assertIsArray($data['seances_par_mois']);
        $this->assertCount(12, $data['seances_par_mois']);

        // L'admin voit les totaux
        $this->assertArrayHasKey('total_conventions', $data);
        $this->assertArrayHasKey('total_formations', $data);
        $this->assertArrayHasKey('total_formateurs', $data);
        $this->assertArrayHasKey('total_clients', $data);

        $this->assertIsInt($data['total_conventions']);
        $this->assertIsInt($data['total_formations']);
        $this->assertIsInt($data['total_formateurs']);
        $this->assertIsInt($data['total_clients']);
    }

    public function testDashboard_asSuperAdmin_returns200WithFullData(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request('GET', '/api/dashboard');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('seances_par_mois', $data);
        $this->assertArrayHasKey('total_conventions', $data);
        $this->assertArrayHasKey('total_formations', $data);
        $this->assertArrayHasKey('total_formateurs', $data);
        $this->assertArrayHasKey('total_clients', $data);
    }

    public function testDashboard_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/dashboard');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testDashboard_seancesParMoisContainsOnlyIntegers(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/dashboard');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);

        foreach ($data['seances_par_mois'] as $index => $count) {
            $this->assertIsInt($count, "Le mois $index doit contenir un entier");
            $this->assertGreaterThanOrEqual(0, $count, "Le compteur de séances doit être >= 0");
        }
    }
}
