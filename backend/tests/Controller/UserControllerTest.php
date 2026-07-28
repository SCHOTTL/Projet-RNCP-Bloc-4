<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Tests pour UserController.
 *
 * Routes couvertes :
 *   GET    /api/users/             (ROLE_SUPER_ADMIN)
 *   POST   /api/users/new          (ROLE_SUPER_ADMIN)
 *   DELETE /api/users/{id}         (ROLE_SUPER_ADMIN)
 *   PUT    /api/users/{id}/role    (ROLE_SUPER_ADMIN)
 *   POST   /api/reset-password/{token}  (public)
 *
 * Prérequis : fixtures chargées + MAILER_DSN=null://null dans .env.test
 */
final class UserControllerTest extends AbstractApiTestCase
{
    // =========================================================
    // GET /api/users/
    // =========================================================

    public function testGetAllUsers_asSuperAdmin_returns200(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request('GET', '/api/users/');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('totalPages', $data);
        // Les mots de passe et resetToken ne doivent pas être exposés
        foreach ($data['data'] as $user) {
            $this->assertArrayNotHasKey('password', $user);
            $this->assertArrayNotHasKey('resetToken', $user);
        }
    }

    public function testGetAllUsers_withPagination_returns200(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request('GET', '/api/users/?page=1');

        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame(1, $data['page']);
    }

    public function testGetAllUsers_asAdmin_returns403(): void
    {
        $client = $this->getAdminClient();
        $client->request('GET', '/api/users/');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testGetAllUsers_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/users/');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/users/new
    // =========================================================

    public function testCreateUser_asSuperAdmin_returns201(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request(
            'POST',
            '/api/users/new',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => 'newuser_' . uniqid() . '@test.com',
                'role'  => 'ROLE_ADMIN',
            ])
        );

        $this->assertResponseStatusCodeSame(201);
    }

    public function testCreateUser_asAdmin_returns403(): void
    {
        $client = $this->getAdminClient();
        $client->request(
            'POST',
            '/api/users/new',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'x@test.com', 'role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateUser_asFormateur_returns403(): void
    {
        $client = $this->getFormateurClient();
        $client->request(
            'POST',
            '/api/users/new',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'x@test.com', 'role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateUser_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/users/new',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'x@test.com', 'role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/reset-password/{token}
    // =========================================================

    public function testResetPassword_withValidToken_returns204(): void
    {
        // createClient() doit être appelé EN PREMIER pour booter le kernel
        $client = static::createClient();

        $em     = static::getContainer()->get('doctrine.orm.entity_manager');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('reset_test_' . uniqid() . '@test.com');
        $user->setRoles(['ROLE_FORMATEUR']);
        $user->setPassword($hasher->hashPassword($user, 'TempPass123!'));
        $token = bin2hex(random_bytes(16));
        $user->setResetToken($token);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
        $em->persist($user);
        $em->flush();
        $client->request(
            'POST',
            '/api/reset-password/' . $token,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['password' => 'NewPass456@'])
        );

        $this->assertResponseStatusCodeSame(204);

        // Vérifie que le token est bien effacé
        $em->refresh($user);
        $this->assertNull($user->getResetToken());
    }

    public function testResetPassword_withInvalidToken_returns400(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/reset-password/tokeninvalide_xxxxxx',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['password' => 'NewPass456@'])
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    // =========================================================
    // DELETE /api/users/{id}
    // =========================================================

    public function testDeleteUser_asSuperAdmin_returns204(): void
    {
        // getSuperAdminClient() doit être appelé EN PREMIER pour booter le kernel via createClient()
        $client = $this->getSuperAdminClient();

        $em     = static::getContainer()->get('doctrine.orm.entity_manager');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('to_delete_' . uniqid() . '@test.com');
        $user->setRoles(['ROLE_ADMIN']);
        $user->setPassword($hasher->hashPassword($user, 'TempPass123!'));
        $em->persist($user);
        $em->flush();
        $userId = $user->getId();
        $client->request('DELETE', '/api/users/' . $userId);

        $this->assertResponseStatusCodeSame(204);
    }

    public function testDeleteUser_notFound_returns404(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request('DELETE', '/api/users/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteUser_trySuperAdmin_returns403(): void
    {
        $client = $this->getSuperAdminClient();
        $repo   = static::getContainer()->get(UserRepository::class);
        $superAdmin = $repo->findOneBy(['email' => 'superadmin@convention.com']);
        $this->assertNotNull($superAdmin, 'Le super admin de fixture est introuvable');

        $client->request('DELETE', '/api/users/' . $superAdmin->getId());

        $this->assertResponseStatusCodeSame(403);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testDeleteUser_asAdmin_returns403(): void
    {
        $client = $this->getAdminClient();
        $repo   = static::getContainer()->get(UserRepository::class);
        $formateur = $repo->findOneBy(['email' => 'formateur@convention.com']);
        $this->assertNotNull($formateur);

        $client->request('DELETE', '/api/users/' . $formateur->getId());

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDeleteUser_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/users/1');

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // PUT /api/users/{id}/role
    // =========================================================

    public function testUpdateUserRole_asSuperAdmin_returns204(): void
    {
        // getSuperAdminClient() doit être appelé EN PREMIER pour booter le kernel via createClient()
        $client = $this->getSuperAdminClient();

        $em     = static::getContainer()->get('doctrine.orm.entity_manager');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('role_test_' . uniqid() . '@test.com');
        $user->setRoles(['ROLE_FORMATEUR']);
        $user->setPassword($hasher->hashPassword($user, 'TempPass123!'));
        $em->persist($user);
        $em->flush();
        $client->request(
            'PUT',
            '/api/users/' . $user->getId() . '/role',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(204);
    }

    public function testUpdateUserRole_notFound_returns404(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request(
            'PUT',
            '/api/users/999999/role',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(404);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testUpdateUserRole_trySuperAdmin_returns403(): void
    {
        $client = $this->getSuperAdminClient();
        $repo   = static::getContainer()->get(UserRepository::class);
        $superAdmin = $repo->findOneBy(['email' => 'superadmin@convention.com']);
        $this->assertNotNull($superAdmin);

        $client->request(
            'PUT',
            '/api/users/' . $superAdmin->getId() . '/role',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(403);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testUpdateUserRole_invalidRole_returns400(): void
    {
        // getSuperAdminClient() doit être appelé EN PREMIER pour booter le kernel via createClient()
        $client = $this->getSuperAdminClient();

        $em     = static::getContainer()->get('doctrine.orm.entity_manager');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('role_invalid_' . uniqid() . '@test.com');
        $user->setRoles(['ROLE_FORMATEUR']);
        $user->setPassword($hasher->hashPassword($user, 'TempPass123!'));
        $em->persist($user);
        $em->flush();
        $client->request(
            'PUT',
            '/api/users/' . $user->getId() . '/role',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['role' => 'ROLE_INEXISTANT'])
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testUpdateUserRole_asAdmin_returns403(): void
    {
        $client = $this->getAdminClient();
        $repo   = static::getContainer()->get(UserRepository::class);
        $formateur = $repo->findOneBy(['email' => 'formateur@convention.com']);
        $this->assertNotNull($formateur);

        $client->request(
            'PUT',
            '/api/users/' . $formateur->getId() . '/role',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(403);
    }

    public function testUpdateUserRole_unauthenticated_returns401(): void
    {
        $client = static::createClient();
        $client->request(
            'PUT',
            '/api/users/1/role',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['role' => 'ROLE_ADMIN'])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    // =========================================================
    // POST /api/users/new — branches manquantes
    // =========================================================

    public function testCreateUser_missingBody_returns400(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request(
            'POST',
            '/api/users/new',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'only@test.com']) // manque 'role'
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testCreateUser_invalidRole_returns400(): void
    {
        $client = $this->getSuperAdminClient();
        $client->request(
            'POST',
            '/api/users/new',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'x@test.com', 'role' => 'ROLE_INEXISTANT'])
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    // =========================================================
    // POST /api/reset-password/{token} — branches manquantes
    // =========================================================

    public function testResetPassword_expiredToken_returns400(): void
    {
        $client = static::createClient();

        $em     = static::getContainer()->get('doctrine.orm.entity_manager');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('expired_' . uniqid() . '@test.com');
        $user->setRoles(['ROLE_FORMATEUR']);
        $user->setPassword($hasher->hashPassword($user, 'TempPass123!'));
        $token = bin2hex(random_bytes(16));
        $user->setResetToken($token);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('-1 hour')); // déjà expiré
        $em->persist($user);
        $em->flush();

        $client->request(
            'POST',
            '/api/reset-password/' . $token,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['password' => 'NewPass456@'])
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testResetPassword_missingBody_returns400(): void
    {
        $client = static::createClient();

        $em     = static::getContainer()->get('doctrine.orm.entity_manager');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('nopwd_' . uniqid() . '@test.com');
        $user->setRoles(['ROLE_FORMATEUR']);
        $user->setPassword($hasher->hashPassword($user, 'TempPass123!'));
        $token = bin2hex(random_bytes(16));
        $user->setResetToken($token);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
        $em->persist($user);
        $em->flush();

        $client->request(
            'POST',
            '/api/reset-password/' . $token,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{}' // pas de champ 'password'
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testResetPassword_weakPassword_returns400(): void
    {
        $client = static::createClient();

        $em     = static::getContainer()->get('doctrine.orm.entity_manager');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('weakpwd_' . uniqid() . '@test.com');
        $user->setRoles(['ROLE_FORMATEUR']);
        $user->setPassword($hasher->hashPassword($user, 'TempPass123!'));
        $token = bin2hex(random_bytes(16));
        $user->setResetToken($token);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
        $em->persist($user);
        $em->flush();

        $client->request(
            'POST',
            '/api/reset-password/' . $token,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['password' => 'simple'])
        );

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    // =========================================================
    // POST /api/logout
    // =========================================================

    public function testLogout_authenticated_returns204(): void
    {
        $client = $this->getAdminClient();
        $client->request('POST', '/api/logout');

        $this->assertResponseStatusCodeSame(204);
        // Le cookie JWT doit être invalidé (Max-Age=0)
        $setCookieHeader = $client->getResponse()->headers->get('Set-Cookie');
        $this->assertNotNull($setCookieHeader);
        $this->assertStringContainsString('jwt=', $setCookieHeader);
    }

    public function testLogout_withoutCookie_returns204(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/logout');

        $this->assertResponseStatusCodeSame(204);
    }
}
