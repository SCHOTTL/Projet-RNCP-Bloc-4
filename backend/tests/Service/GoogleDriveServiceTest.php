<?php

namespace App\Tests\Service;

use App\Service\GoogleDriveService;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour GoogleDriveService.
 *
 * Ces tests vérifient la logique du constructeur sans appel réseau :
 *  - token manquant              → RuntimeException
 *  - token expiré sans refresh   → RuntimeException
 *  - token valide (non expiré)   → succès
 *
 * Les méthodes createConventionFolder() et uploadFile() nécessitent un vrai
 * client Google Drive et sont couvertes par les tests d'intégration du
 * ConventionControllerTest via un mock injecté dans le container Symfony.
 */
final class GoogleDriveServiceTest extends TestCase
{
    private string $tmpDir;
    private string $credentialsPath;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/gdrive_test_' . uniqid();
        mkdir($this->tmpDir, 0777, true);

        // credentials.json minimal valide (type "installed" OAuth2)
        $this->credentialsPath = $this->tmpDir . '/credentials.json';
        file_put_contents($this->credentialsPath, json_encode([
            'installed' => [
                'client_id'     => 'test-client-id.apps.googleusercontent.com',
                'client_secret' => 'test-secret',
                'redirect_uris' => ['http://localhost'],
                'auth_uri'      => 'https://accounts.google.com/o/oauth2/auth',
                'token_uri'     => 'https://oauth2.googleapis.com/token',
            ],
        ]));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tmpDir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->tmpDir);
    }

    // =========================================================
    // Cas d'erreur : token manquant
    // =========================================================

    public function testConstructor_throwsRuntimeExceptionWhenTokenFileDoesNotExist(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Token Google Drive introuvable/');

        new GoogleDriveService(
            $this->credentialsPath,
            $this->tmpDir . '/does_not_exist.json',
            'fake-root-folder-id'
        );
    }

    // =========================================================
    // Cas d'erreur : token expiré sans refresh_token
    // =========================================================

    public function testConstructor_throwsRuntimeExceptionWhenTokenExpiredAndNoRefreshToken(): void
    {
        $tokenPath = $this->tmpDir . '/token.json';
        file_put_contents($tokenPath, json_encode([
            'access_token' => 'expired-access-token',
            'expires_in'   => 3600,
            'created'      => 1_000_000, // timestamp Unix 1970 : définitivement expiré
            'token_type'   => 'Bearer',
            // pas de 'refresh_token'
        ]));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/refresh token/');

        new GoogleDriveService($this->credentialsPath, $tokenPath, 'fake-root-folder-id');
    }

    // =========================================================
    // Happy path : token valide (non expiré)
    // =========================================================

    public function testConstructor_returnsInstanceWithFreshToken(): void
    {
        $tokenPath = $this->tmpDir . '/token.json';
        // Token créé à l'instant, valide pendant 1 heure
        file_put_contents($tokenPath, json_encode([
            'access_token' => 'fresh-access-token',
            'expires_in'   => 3600,
            'created'      => time(),
            'token_type'   => 'Bearer',
        ]));

        $service = new GoogleDriveService(
            $this->credentialsPath,
            $tokenPath,
            'fake-root-folder-id'
        );

        $this->assertInstanceOf(GoogleDriveService::class, $service);
    }

    // =========================================================
    // Token expiré AVEC refresh_token
    // =========================================================

    /**
     * Quand le token est expiré mais qu'un refresh_token est présent,
     * le service NE doit PAS lever notre RuntimeException "no refresh token".
     * Il tente l'appel réseau fetchAccessTokenWithRefreshToken() — qui peut
     * échouer (pas de réseau réel en test), mais ce n'est pas notre erreur
     * applicative.
     */
    public function testConstructor_withExpiredTokenAndRefreshToken_doesNotThrowCustomNoRefreshException(): void
    {
        $tokenPath = $this->tmpDir . '/token.json';
        file_put_contents($tokenPath, json_encode([
            'access_token'  => 'expired-access-token',
            'refresh_token' => 'a-valid-refresh-token',
            'expires_in'    => 3600,
            'created'       => 1_000_000,
            'token_type'    => 'Bearer',
        ]));

        try {
            new GoogleDriveService($this->credentialsPath, $tokenPath, 'fake-root-folder-id');
            // Si aucune exception : le refresh a fonctionné (rare en test)
            $this->assertTrue(true);
        } catch (\RuntimeException $e) {
            // Si RuntimeException, ce NE doit PAS être notre message "no refresh token"
            $this->assertStringNotContainsString(
                'refresh token',
                $e->getMessage(),
                'Le service ne devrait pas lever "no refresh token" quand refresh_token est présent'
            );
        } catch (\Exception) {
            // Toute autre exception (réseau, auth Google) est attendue en test : le bon chemin a été pris
            $this->assertTrue(true);
        }
    }
}
