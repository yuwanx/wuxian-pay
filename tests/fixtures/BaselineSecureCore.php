<?php
declare(strict_types=1);
namespace lib;
// Only the pre-fix quickCheck API used by the retained accounting method.
// Signature verification remains real; the new transaction guard is deliberately
// absent to reproduce the prior release. Loaded only by the CLI baseline harness.
require_once ROOT . 'includes/security/LicenseVerifier.php';
final class SecureCore
{
    public static function quickCheck($db) { \lib\security\LicenseVerifier::requireValid(); return true; }
}
