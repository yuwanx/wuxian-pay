<?php
declare(strict_types=1);
namespace lib;

require_once dirname(__DIR__) . '/security/LicenseVerifier.php';
require_once dirname(__DIR__) . '/security/PaymentContext.php';
use lib\security\LicenseVerifier;

class SecureCore
{
    public static function setDb($db) {}
    public static function verify($level = 1) { LicenseVerifier::requireValid(); return true; }
    public static function verifyPayment() { return LicenseVerifier::valid(); }
    public static function embed($db, $level = 1) { return self::verify($level); }
    public static function embedPayment($db) { LicenseVerifier::requireValid(); return true; }
    public static function quickCheck($db) {
        // Legacy callers sometimes ignore the return value, so failure must interrupt execution.
        LicenseVerifier::requireValid();
        \lib\security\PaymentContext::guardAccountingEntry($db);
        return true;
    }
    public static function refreshLicense($db) {
        try { LicenseVerifier::claims((getenv('LICENSE_VERIFY_URL') ?: '') !== ''); return true; }
        catch (\Throwable $e) { return false; }
    }
    public static function isPro($db = null) {
        try { return in_array('pro', LicenseVerifier::claims()['features'], true); }
        catch (\Throwable $e) { return false; }
    }
    public static function getStatus($db) {
        try {
            $c = LicenseVerifier::claims();
            $selfHosted = ($c['mode'] ?? '') === 'self_hosted';
            return ['mode' => $selfHosted ? 'self_hosted' : 'signed', 'cached' => !$selfHosted,
                'valid' => true, 'host' => $c['host'], 'expire_time' => $c['expires_at']];
        } catch (\Throwable $e) { return ['cached' => false, 'valid' => false, 'host' => getenv('LICENSE_HOST') ?: '', 'expire_time' => 0]; }
    }
}
