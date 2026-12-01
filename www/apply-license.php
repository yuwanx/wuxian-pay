<?php
declare(strict_types=1);
// Import an issuer-signed lease; this tool contains no signing/private key.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/includes/security/LicenseVerifier.php';
use lib\security\LicenseVerifier;
try {
    $arg = $argv[1] ?? '';
    if ($arg === '--list') {
        $c = LicenseVerifier::claims();
        echo json_encode(['valid' => true, 'host' => $c['host'], 'license_id' => $c['license_id'], 'expires_at' => $c['expires_at'], 'features' => $c['features']], JSON_PRETTY_PRINT), "\n";
    } elseif ($arg === '--clear') {
        $path = LicenseVerifier::documentPath();
        if (is_file($path) && !unlink($path)) { throw new RuntimeException('license_remove_failed'); }
        echo "Signed license removed.\n";
    } elseif ($arg === '--import' && isset($argv[2]) && is_file($argv[2])) {
        $raw = file_get_contents($argv[2], false, null, 0, LicenseVerifier::MAX_DOCUMENT_BYTES + 1);
        $c = LicenseVerifier::import((string) $raw);
        echo 'Verified license imported for ' . $c['host'] . "\n";
    } else {
        fwrite(STDERR, "Usage: php apply-license.php --import /path/to/signed-license.json | --list | --clear\n");
        exit(2);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'License validation failed: ' . $e->getMessage() . "\n");
    exit(1);
}
