<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
$key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
if ($key === false) { throw new RuntimeException('fixture_key_failed'); }
$claims = ['version' => 1, 'app_uid' => 3, 'license_id' => 'local-regression', 'host' => getenv('LICENSE_HOST'),
    'issued_at' => time(), 'not_before' => time(), 'expires_at' => time() + 3600, 'features' => ['pro'], 'subject' => 'fixture'];
$payload = json_encode($claims, JSON_THROW_ON_ERROR);
openssl_sign($payload, $sig, $key, OPENSSL_ALGO_SHA256);
file_put_contents('/trust-fixture/public.pem', openssl_pkey_get_details($key)['key']);
file_put_contents('/fixtures/license.json', json_encode(['payload' => base64_encode($payload), 'signature' => base64_encode($sig)]));
chmod('/trust-fixture/public.pem', 0644);
chmod('/fixtures/license.json', 0600);
chown('/fixtures', 1000);
chmod('/fixtures', 0700);
chown('/fixtures/license.json', 1000);
// No issuer private key is persisted by the regression suite.
echo "Ephemeral regression lease created.\n";
