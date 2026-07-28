<?php
require '/app/vendor/autoload.php';
$client = new Google\Client();
$client->setAuthConfig('/app/config/google/credentials.json');
$client->addScope(Google\Service\Drive::DRIVE);
$client->setAccessType('offline');
$tokenData = json_decode(file_get_contents('/app/config/google/token.json'), true);
$client->setAccessToken($tokenData);
if ($client->isAccessTokenExpired()) {
    echo "Token expire, tentative refresh..." . PHP_EOL;
    $refresh = $client->getRefreshToken();
    if (!$refresh) { echo "Pas de refresh token!" . PHP_EOL; exit(1); }
    $new = $client->fetchAccessTokenWithRefreshToken($refresh);
    echo "Resultat refresh: " . json_encode($new) . PHP_EOL;
} else {
    echo "Token valide, test connexion..." . PHP_EOL;
    try {
        $drive = new Google\Service\Drive($client);
        $drive->files->listFiles(['pageSize' => 1]);
        echo "Drive OK" . PHP_EOL;
    } catch (Exception $e) {
        echo "Erreur Drive: " . $e->getMessage() . PHP_EOL;
    }
}
