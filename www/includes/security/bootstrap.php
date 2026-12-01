<?php
// This file is also configured as auto_prepend_file for FPM, before legacy endpoints.
if (PHP_SAPI === 'cli' || defined('WUXIAN_SECURITY_BOOTSTRAPPED')) {
    return;
}
define('WUXIAN_SECURITY_BOOTSTRAPPED', true);
// Client-supplied forwarding headers are not identity evidence. Configure nginx
// real_ip with explicit trusted proxy ranges; the application uses REMOTE_ADDR.
foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'HTTP_FORWARDED', 'HTTP_CF_CONNECTING_IP'] as $header) {
    unset($_SERVER[$header]);
}
$script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
if (preg_match('~/(?:config\.php|apply-license\.php|payment-outbox\.php|install/.*|(?:includes|plugins)/.*|(?:admin|user)/(?:test[^/]*|diagnose_[^/]*|create_[^/]*|update[^/]*|template_install)\.php)$~i', $script)) {
    http_response_code(404);
    exit;
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');
require_once __DIR__ . '/LicenseVerifier.php';
try {
    \lib\security\LicenseVerifier::requireValid();
} catch (\Throwable $e) {
    $error = getenv('APP_DEPLOYMENT_MODE') === 'self_hosted' ? 'deployment_configuration_failed' : 'license_validation_failed';
    error_log('security: ' . $error);
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode(['code' => 503, 'msg' => $error]));
}
// Register namespaced admission hooks before any endpoint can first resolve a
// fallback call in legacy bytecode. CLI workers load their role before common.php.
require_once __DIR__ . '/payment-functions.php';
