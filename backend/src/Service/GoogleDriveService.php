<?php

namespace App\Service;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;

class GoogleDriveService
{
    private Drive $drive;
    private string $rootFolderId;

    public function __construct(string $credentialsPath, string $tokenPath, string $rootFolderId)
    {
        $client = new Client();
        $client->setAuthConfig($credentialsPath);
        $client->addScope(Drive::DRIVE);
        $client->setAccessType('offline');

        if (!file_exists($tokenPath)) {
            throw new \RuntimeException(
                'Token Google Drive introuvable. Lance php scripts/get_google_token.php d\'abord.'
            );
        }

        $tokenData = json_decode((string) file_get_contents($tokenPath), true);
        $client->setAccessToken($tokenData);

        if ($client->isAccessTokenExpired()) {
            $refreshToken = $client->getRefreshToken();
            if (!$refreshToken) {
                throw new \RuntimeException(
                    'Token Google Drive expiré sans refresh token. Relance php scripts/get_google_token.php.'
                );
            }
            $newToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);
            // preserve refresh_token (Google ne le renvoie pas à chaque refresh)
            if (!isset($newToken['refresh_token'])) {
                $newToken['refresh_token'] = $refreshToken;
            }
            file_put_contents($tokenPath, json_encode($newToken, JSON_PRETTY_PRINT));
            $client->setAccessToken($newToken);
        }

        $this->drive = new Drive($client);
        $this->rootFolderId = $rootFolderId;
    }

    public function createConventionFolder(string $formationName, string $clientName, \DateTime $date): string
    {
        $folderName = sprintf(
            'Convention %s pour le client %s du %s',
            $formationName,
            $clientName,
            $date->format('d-m-Y')
        );

        $folderMetadata = new DriveFile([
            'name'     => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents'  => [$this->rootFolderId],
        ]);

        $folder = $this->drive->files->create($folderMetadata, ['fields' => 'id']);

        return $folder->getId();
    }

    public function uploadFile(string $filePath, string $fileName, string $folderId): string
    {
        $fileMetadata = new DriveFile([
            'name'    => $fileName,
            'parents' => [$folderId],
        ]);

        $content = file_get_contents($filePath);

        $file = $this->drive->files->create($fileMetadata, [
            'data'       => $content,
            'mimeType'   => 'application/pdf',
            'uploadType' => 'multipart',
            'fields'     => 'id',
        ]);

        return $file->getId();
    }
}
