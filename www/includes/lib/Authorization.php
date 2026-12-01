<?php
declare(strict_types=1);
namespace lib;

require_once dirname(__DIR__) . '/security/LicenseVerifier.php';
use lib\security\LicenseVerifier;

/** Software-license compatibility facade; never authenticates a site user. */
class Authorization
{
    public function __construct($cacheFile, $domain, $app_uid, $xxname, $dbconfig, $authcode, $conf)
    {
        if ((int) $app_uid !== 3) { throw new \RuntimeException('license_application_mismatch'); }
        LicenseVerifier::requireValid();
    }
    public static function needJsCheck() { return false; }
    public static function getJsCheckScript() { return ''; }
    public static function forceVerify() {
        try { LicenseVerifier::claims((getenv('LICENSE_VERIFY_URL') ?: '') !== ''); return true; }
        catch (\Throwable $e) { return false; }
    }
    private static function identity($domain, string $field): string {
        try {
            $claims = LicenseVerifier::claims();
            if ($domain !== '' && LicenseVerifier::normalizeHost((string) $domain) !== LicenseVerifier::host()) { return ''; }
            return (string) ($claims[$field] ?? '');
        } catch (\Throwable $e) { return ''; }
    }
    public static function getAuthQQ($domain = '') { return self::identity($domain, 'subject'); }
    public static function getAuthDailiUser($domain = '') { return self::identity($domain, 'dealer_user'); }
    public static function getAuthDailiQQ($domain = '') { return self::identity($domain, 'dealer_qq'); }
    public static function saveAuthQQ($domain, $qq, $dailiUser = '', $dailiQQ = '') { return false; }
    public static function clearDomainAuthcodeMapping($domain = '') { return true; }
    public static function verifyTripleMatch($loginUser = '', $domain = '', $requirePro = true) {
        $result = ['pass' => false, 'msg' => 'license_identity_mismatch', 'auth_qq' => '', 'daili_user' => '', 'daili_qq' => ''];
        try {
            $claims = LicenseVerifier::requireValid();
            if ($domain !== '' && LicenseVerifier::normalizeHost((string) $domain) !== LicenseVerifier::host()) { return $result; }
            if (($claims['mode'] ?? '') === 'self_hosted') {
                // This used to compare the software purchaser/dealer identity,
                // not a login password/session. Self-hosted has no such purchaser.
                $result['pass'] = true;
                $result['msg'] = 'self_hosted';
                return $result;
            }
            $result['auth_qq'] = (string) ($claims['subject'] ?? '');
            $result['daili_user'] = (string) ($claims['dealer_user'] ?? '');
            $result['daili_qq'] = (string) ($claims['dealer_qq'] ?? '');
            $identities = array_filter([$result['auth_qq'], $result['daili_user'], $result['daili_qq']], 'strlen');
            $result['pass'] = $identities !== [] && ($loginUser === '' || in_array((string) $loginUser, $identities, true)) &&
                (!$requirePro || in_array('pro', $claims['features'], true));
            $result['msg'] = $result['pass'] ? '验证通过' : 'license_identity_or_feature_mismatch';
        } catch (\Throwable $e) {}
        return $result;
    }
    public static function decryptData($data) {
        // Legacy symmetric authorization blobs carry no trusted issuer signature.
        return '';
    }
    public static function renderProRequired($featureName = '', $targetUrl = '') {
        http_response_code(403);
        echo self::renderProRequiredInline($featureName);
        exit;
    }
    public static function renderProRequiredInline($featureName = '') {
        return '<div role="alert">功能需要有效专业版授权：' . htmlspecialchars((string) $featureName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>';
    }
    public static function renderProRequiredModal($featureName = '') { return self::renderProRequiredInline($featureName); }
}
