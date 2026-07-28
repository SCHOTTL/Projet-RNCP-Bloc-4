<?php

$opensslConfig = __DIR__ . '/openssl.cfg';

// Crée le fichier de config s'il n'existe pas
if (!file_exists($opensslConfig)) {
    file_put_contents($opensslConfig, "[req]
default_bits = 2048
default_keyfile = private.pem
distinguished_name = req_distinguished_name

[req_distinguished_name]
");
}

$config = [
    'digest_alg' => 'sha256',
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'config' => __DIR__ . '/openssl.cfg'
];

$passphrase = 'safe-JWT_PAS5PHRAS3!';

$key = openssl_pkey_new($config);

if ($key === false) {
    while ($error = openssl_error_string()) {
        echo $error . "\n";
    }
    exit(1);
}

// Exporte la clé privée AVEC la passphrase
openssl_pkey_export($key, $privateKey, $passphrase, ['config' => __DIR__ . '/openssl.cfg']);

$details = openssl_pkey_get_details($key);
$publicKey = $details['key'];

file_put_contents('config/jwt/private.pem', $privateKey);
file_put_contents('config/jwt/public.pem', $publicKey);
echo "Clés générées avec succès.\n";
