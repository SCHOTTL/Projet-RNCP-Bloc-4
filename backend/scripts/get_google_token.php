<?php

/**
 * Script à lancer UNE SEULE FOIS en local pour générer le token OAuth2 Google Drive.
 * Usage : php scripts/get_google_token.php
 */

require __DIR__ . '/../vendor/autoload.php';

$credentialsPath = __DIR__ . '/../config/google/credentials.json';
$tokenPath       = __DIR__ . '/../config/google/token.json';

if (!file_exists($credentialsPath)) {
    echo "Erreur : fichier credentials.json introuvable dans config/google/\n";
    exit(1);
}

// Sur Windows, PHP n'a pas le bundle SSL par défaut — on le désactive pour ce script local uniquement
$httpClient = new GuzzleHttp\Client(['verify' => false]);

$client = new Google\Client();
$client->setHttpClient($httpClient);
$client->setAuthConfig($credentialsPath);
$client->addScope(Google\Service\Drive::DRIVE);
$client->setAccessType('offline');
$client->setPrompt('consent'); // force l'obtention du refresh_token
$client->setRedirectUri('http://localhost');

$authUrl = $client->createAuthUrl();

echo "=== Génération du token Google Drive ===\n\n";
echo "1. Ouvre cette URL dans ton navigateur :\n\n$authUrl\n\n";
echo "2. Connecte-toi avec ton compte Google et accepte les permissions.\n";
echo "3. Google redirige vers http://localhost/?code=CODE&scope=...\n";
echo "   La page affiche 'Impossible d'accéder au site' (normal, c'est voulu).\n";
echo "   Copie l'URL complète depuis la barre d'adresse et colle-la ici.\n\n";
echo "Colle l'URL de redirection (ou juste le code) ici et appuie sur Entrée : ";

$input = trim(fgets(STDIN));

// Accepte soit l'URL complète soit juste le code
if (str_starts_with($input, 'http')) {
    parse_str(parse_url($input, PHP_URL_QUERY), $params);
    $authCode = $params['code'] ?? '';
} else {
    $authCode = $input;
}

if (empty($authCode)) {
    echo "Erreur : code introuvable dans la valeur fournie.\n";
    exit(1);
}

$accessToken = $client->fetchAccessTokenWithAuthCode($authCode);

if (isset($accessToken['error'])) {
    echo "\nErreur : " . $accessToken['error'] . ' — ' . ($accessToken['error_description'] ?? '') . "\n";
    exit(1);
}

file_put_contents($tokenPath, json_encode($accessToken, JSON_PRETTY_PRINT));

echo "\n✓ Token sauvegardé dans config/google/token.json\n";
echo "Tu peux maintenant rebuilder Docker.\n";
