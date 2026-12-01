<?php
declare(strict_types=1);
namespace lib;
require_once __DIR__ . '/SecureCore.php';
class ProCheck
{
    public static function verify() { return SecureCore::isPro(); }
    public static function forceVerify() { return self::verify(); }
    public static function clearCache() { return true; }
    public static function forceRefresh() { return self::verify(); }
    public static function syncRefresh() { return self::verify(); }
    public static function checkAndExit() {
        if (!self::verify()) {
            require_once __DIR__ . '/Authorization.php';
            Authorization::renderProRequired();
        }
        return true;
    }
}
