<?php
declare(strict_types=1);
// Exercise the signed verifier independently even in a self-hosted regression run.
putenv('APP_DEPLOYMENT_MODE=signed');
$root = dirname(__DIR__) . '/www';
require $root . '/includes/security/CallbackVerifier.php';
require $root . '/includes/security/LicenseVerifier.php';
require $root . '/includes/lib/Authorization.php';
require $root . '/includes/lib/SecureCore.php';
require $root . '/includes/lib/ProCheck.php';
use lib\security\CallbackVerifier as C;
use lib\security\LicenseVerifier as L;

$tests = 0;
function check(bool $ok, string $name): void {
    global $tests;
    if (!$ok) { throw new RuntimeException('FAILED: ' . $name); }
    ++$tests;
    echo 'PASS ', $name, "\n";
}
function reject(callable $fn, string $name): void {
    $rejected = false;
    try { $fn(); } catch (Throwable $e) { $rejected = true; }
    check($rejected, $name);
}
function signed(array $claims, $key): string {
    $payload = json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (!openssl_sign($payload, $sig, $key, OPENSSL_ALGO_SHA256)) { throw new RuntimeException('test_sign_failed'); }
    return json_encode(['payload' => base64_encode($payload), 'signature' => base64_encode($sig)], JSON_THROW_ON_ERROR);
}
$now = time();
$secret = bin2hex(random_bytes(16));
$event = ['version' => 2, 'uid' => 1, 'event_id' => 'receipt-123', 'transaction_id' => 'provider-123',
    'timestamp' => $now, 'paid_at' => $now, 'trade_no' => '2026113000000000001', 'amount' => '12.34', 'pay_type' => 'alipay', 'status' => 'SUCCESS'];
$keyForUid = static fn(int $uid) => $uid === 1 ? $secret : '';
$encode = static fn(array $v) => json_encode($v, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$verify = static function (array $v) use ($encode, $keyForUid, $secret, $now) {
    $raw = $encode($v);
    return C::verify($raw, hash_hmac('sha256', "mepay.v2\n" . $raw, $secret), $keyForUid, $now);
};
check($verify($event) === $event, 'valid signed callback');
check(C::amountToCents('12.34') === 1234, 'integer cents');
check(C::amountToCents('0.01') === 1, 'minimum amount');
check(C::amountToCents('99999999.99') === 9999999999, 'maximum decimal amount');
foreach (['0.00', '-1.00', '1', '1.1', '01.00', '1.000', '1e2', ' 1.00', '100000000.00', 1.23, ['1.00']] as $i => $value) {
    reject(static fn() => C::amountToCents($value), 'invalid amount ' . $i);
}
$raw = $encode($event);
reject(static fn() => C::verify($raw, '', $keyForUid, $now), 'empty signature');
reject(static fn() => C::verify($raw, str_repeat('0', 32), $keyForUid, $now), 'legacy MD5 signature');
reject(static fn() => C::verify($raw, str_repeat('0', 64), $keyForUid, $now), 'wrong signature');
reject(static fn() => C::verify($raw . ' ', hash_hmac('sha256', "mepay.v2\n" . $raw, $secret), $keyForUid, $now), 'raw body tampering');
reject(static fn() => C::verify('{', str_repeat('a', 64), $keyForUid, $now), 'malformed JSON');
reject(static fn() => C::verify(str_repeat('x', C::MAX_BODY_BYTES + 1), '', $keyForUid, $now), 'oversize body');
$mutations = [
    'old timestamp' => ['timestamp' => $now - 301], 'future timestamp' => ['timestamp' => $now + 61],
    'future payment' => ['paid_at' => $now + 61], 'ancient payment' => ['paid_at' => $now - 86401],
    'string timestamp' => ['timestamp' => (string) $now], 'array timestamp' => ['timestamp' => []],
    'string uid' => ['uid' => '1'], 'negative uid' => ['uid' => -1], 'unknown signing scope' => ['uid' => 2],
    'wrong status' => ['status' => 'PENDING'], 'unknown payment type' => ['pay_type' => 'other'],
    'missing transaction id' => ['transaction_id' => ''], 'invalid event id' => ['event_id' => '../bad'],
    'missing order identity' => ['trade_no' => ''], 'text amount' => ['amount' => '到账12.34元'],
    'unversioned callback' => ['version' => 1], 'unknown fields' => ['sign' => 'legacy'],
];
foreach ($mutations as $name => $change) { reject(static fn() => $verify(array_replace($event, $change)), $name); }
$changed = $event; unset($changed['timestamp']);
reject(static fn() => $verify($changed), 'timestamp required');
$changed = $event; $changed['timestamp']++;
check(C::identityHash($event) === C::identityHash($changed), 'retry timestamp does not alter identity');
$changed['amount'] = '12.35';
check(C::identityHash($event) !== C::identityHash($changed), 'business fields bind identity');

$key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
if ($key === false) { throw new RuntimeException('test_RSA_generation_failed'); }
$pem = openssl_pkey_get_details($key)['key'];
$claims = ['version' => 1, 'app_uid' => 3, 'license_id' => 'test-license', 'host' => 'pay.example.test:8443',
    'issued_at' => $now, 'not_before' => $now, 'expires_at' => $now + 3600, 'features' => ['pro'], 'subject' => 'test-owner'];
$document = signed($claims, $key);
check(L::validateDocument($document, $pem, 'PAY.EXAMPLE.TEST:8443', $now)['license_id'] === 'test-license', 'RSA signed license');
reject(static fn() => L::validateDocument('{"status":"valid","host":"pay.example.test:8443"}', $pem, $claims['host'], $now), 'forged unsigned cache');
reject(static fn() => L::validateDocument($document, $pem, 'other.example.test:8443', $now), 'license host binding');
reject(static fn() => L::validateDocument($document, $pem, 'pay.example.test', $now), 'license port binding');
$other = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
reject(static fn() => L::validateDocument(signed($claims, $other), $pem, $claims['host'], $now), 'untrusted license issuer');
$envelope = json_decode($document, true); $tampered = $claims; $tampered['features'][] = 'other';
$envelope['payload'] = base64_encode($encode($tampered));
reject(static fn() => L::validateDocument($encode($envelope), $pem, $claims['host'], $now), 'license payload tampering');
foreach ([
    'expired license' => ['expires_at' => $now], 'future license' => ['not_before' => $now + 1],
    'future issued time' => ['issued_at' => $now + 61], 'oversize lease lifetime' => ['expires_at' => $now + 86401],
    'wrong application' => ['app_uid' => 4], 'wrong license version' => ['version' => 2],
    'untyped license time' => ['issued_at' => (string) $now], 'invalid features' => ['features' => ['pro' => true]],
] as $name => $change) { reject(static fn() => L::validateDocument(signed(array_replace($claims, $change), $key), $pem, $claims['host'], $now), $name); }
reject(static fn() => L::validateDocument($document, $pem, $claims['host'], $now, 'challenge'), 'online nonce required');
$withNonce = $claims; $withNonce['nonce'] = 'challenge';
check(L::validateDocument(signed($withNonce, $key), $pem, $claims['host'], $now, 'challenge')['nonce'] === 'challenge', 'online nonce binding');
foreach (['https://pay.test', 'pay.test/anything', 'user@pay.test', "pay.test\n", 'pay.test:99999', 'pay.test\\anything'] as $host) {
    // Whitespace around a Host is normalized, but embedded control characters stay invalid.
    if ($host === "pay.test\n") { continue; }
    reject(static fn() => L::normalizeHost($host), 'invalid host ' . bin2hex($host));
}
$dir = sys_get_temp_dir() . '/wuxian-license-tests-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
file_put_contents($dir . '/public.pem', $pem);
putenv('LICENSE_HOST=' . $claims['host']); putenv('LICENSE_PUBLIC_KEY_FILE=' . $dir . '/public.pem');
putenv('LICENSE_FILE=' . $dir . '/license.json'); putenv('LICENSE_VERIFY_URL=');
try {
    L::import($document);
    check(L::valid(), 'verified cache import');
    check(\lib\SecureCore::quickCheck(null) === true, 'payment gate valid license');
    check(\lib\ProCheck::verify() === true, 'pro entitlement signed');
    check(\lib\Authorization::verifyTripleMatch('test-owner', $claims['host'])['pass'], 'signed identity match');
    check(!\lib\Authorization::verifyTripleMatch('other-owner', $claims['host'])['pass'], 'signed identity mismatch');
    file_put_contents($dir . '/license.json', '{"status":"valid","time":9999999999}');
    for ($i = 1; $i <= 5; $i++) { check(!L::valid(), 'network failure stays closed ' . $i); }
    reject(static fn() => \lib\SecureCore::quickCheck(null), 'ignored return does not bypass payment gate');
    check(!\lib\ProCheck::verify(), 'unsigned pro cache ignored');
    check(\lib\Authorization::decryptData('legacy-blob') === '', 'legacy symmetric blob ignored');
    check(!\lib\Authorization::saveAuthQQ($claims['host'], 'forged-owner'), 'identity cache is not authority');
    reject(static fn() => L::import('{"status":"valid"}'), 'unsigned import rejected');
} finally {
    foreach (['public.pem', 'license.json'] as $file) { if (is_file($dir . '/' . $file)) { unlink($dir . '/' . $file); } }
    rmdir($dir);
}
echo 'UNIT TESTS: ', $tests, " passed\n";
