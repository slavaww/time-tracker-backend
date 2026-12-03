<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

$jwtDir = dirname(__DIR__).'/config/jwt';
if (!is_file($jwtDir.'/private.pem')) {
    if (!is_dir($jwtDir)) {
        mkdir($jwtDir, 0775, true);
    }
    $key = openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);
    if ($key === false) {
        throw new RuntimeException('Unable to generate a JWT key pair.');
    }
    openssl_pkey_export($key, $private);
    $details = openssl_pkey_get_details($key);
    file_put_contents($jwtDir.'/private.pem', $private);
    file_put_contents($jwtDir.'/public.pem', $details['key']);
}

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
