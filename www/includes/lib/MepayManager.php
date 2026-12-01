<?php
declare(strict_types=1);
namespace lib;

class MepayManager
{
    private const DEFAULTS = [
        'open' => '0', 'protocol_version' => '0', 'random_amount' => '0', 'order_expire' => '5', 'user_can_config' => '0',
        'force_user_config' => '0', 'show_in_cashier' => '0', 'alipay_url' => '', 'wxpay_url' => '', 'qqpay_url' => '', 'callback_key' => '',
    ];
    public static function ensureTables() {
        // Schema changes belong to the CLI migration, not public request handlers.
        return true;
    }
    public static function getGlobalConfig() {
        global $DB;
        $config = self::DEFAULTS;
        foreach ($config as $name => $default) {
            $v = $DB->getColumn('SELECT v FROM pre_config WHERE k=?', ['mepay_' . $name]);
            if ($v !== false && $v !== null) { $config[$name] = (string) $v; }
        }
        return $config;
    }
    private static function validateUrl($value): string {
        if (!is_string($value) || strlen($value) > 4096 || preg_match('/[\x00-\x20]/', $value)) { throw new \InvalidArgumentException('payment_url_invalid'); }
        if ($value === '') { return ''; }
        $p = parse_url($value);
        if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['https', 'alipays', 'weixin', 'mqqapi'], true) ||
            isset($p['user']) || isset($p['pass']) || empty($p['host'])) { throw new \InvalidArgumentException('payment_url_invalid'); }
        return $value;
    }
    public static function saveGlobalConfig($data) {
        global $DB;
        foreach (self::DEFAULTS as $name => $default) {
            if (in_array($name, ['callback_key', 'protocol_version'], true)) { continue; }
            $key = 'mepay_' . $name;
            if (!array_key_exists($key, $data)) { continue; }
            $value = $data[$key];
            if (substr($name, -4) === '_url') { $value = self::validateUrl($value); }
            elseif ($name === 'order_expire') {
                if (!is_scalar($value) || !ctype_digit((string) $value) || (int) $value < 1 || (int) $value > 1440) { throw new \InvalidArgumentException('order_expire_invalid'); }
            } elseif (!is_scalar($value) || !in_array((string) $value, ['0', '1'], true)) { throw new \InvalidArgumentException('setting_invalid'); }
            if ($DB->exec('REPLACE INTO pre_config (k,v) VALUES (?,?)', [$key, (string) $value]) === false) { throw new \RuntimeException('config_write_failed'); }
        }
        if (self::getGlobalConfig()['callback_key'] === '') { self::ensureGlobalCallbackKey(); }
        return true;
    }
    public static function getUserConfig($uid) {
        global $DB;
        return $DB->getRow('SELECT * FROM pre_user_mepay WHERE uid=?', [(int) $uid]) ?: [];
    }
    public static function saveUserConfig($uid, $data) {
        global $DB;
        $uid = (int) $uid;
        if ($uid <= 0) { throw new \InvalidArgumentException('uid_invalid'); }
        $values = [];
        foreach (['alipay_url', 'wxpay_url', 'qqpay_url'] as $field) {
            if (array_key_exists($field, $data)) { $values[$field] = self::validateUrl($data[$field]); }
        }
        foreach (['show_in_cashier', 'status'] as $field) {
            if (array_key_exists($field, $data)) {
                if (!is_scalar($data[$field]) || !in_array((string) $data[$field], ['0', '1'], true)) { throw new \InvalidArgumentException('setting_invalid'); }
                $values[$field] = (int) $data[$field];
            }
        }
        $key = self::ensureUserCallbackKey($uid);
        $values['updatetime'] = date('Y-m-d H:i:s');
        return $DB->update('user_mepay', $values, ['uid' => $uid]) !== false;
    }
    public static function generateCallbackKey() { return bin2hex(random_bytes(16)); }
    public static function regenerateGlobalCallbackKey() {
        global $DB;
        $key = self::generateCallbackKey();
        if ($DB->exec("REPLACE INTO pre_config (k,v) VALUES ('mepay_callback_key',?)", [$key]) === false) { throw new \RuntimeException('key_write_failed'); }
        return $key;
    }
    private static function ensureGlobalCallbackKey(): string {
        global $DB;
        $key = self::generateCallbackKey();
        if ($DB->exec("INSERT INTO pre_config (k,v) VALUES ('mepay_callback_key',?) ON DUPLICATE KEY UPDATE v=IF(v IS NULL OR BINARY v NOT REGEXP '^[0-9a-f]{32,64}$',VALUES(v),v)", [$key]) === false) {
            throw new \RuntimeException('key_write_failed');
        }
        $stored = $DB->getColumn("SELECT v FROM pre_config WHERE k='mepay_callback_key'");
        if (!is_string($stored) || !preg_match('/\A[0-9a-f]{32,64}\z/D', $stored)) { throw new \RuntimeException('key_read_failed'); }
        return $stored;
    }
    public static function ensureUserCallbackKey($uid, $key = '') {
        global $DB;
        $uid = (int) $uid;
        if ($uid <= 0) { throw new \InvalidArgumentException('uid_invalid'); }
        $current = self::getUserConfig($uid);
        if (is_string($current['callback_key'] ?? null) && preg_match('/\A[0-9a-f]{32}\z/D', $current['callback_key'])) { return $current['callback_key']; }
        // Ignore caller-selected key material; collectors receive a CSPRNG-generated key.
        $key = self::generateCallbackKey();
        if ($DB->exec("INSERT INTO pre_user_mepay (uid,callback_key,status,addtime,updatetime) VALUES (?,?,1,NOW(),NOW()) ON DUPLICATE KEY UPDATE callback_key=IF(callback_key IS NULL OR BINARY callback_key NOT REGEXP '^[0-9a-f]{32}$',VALUES(callback_key),callback_key),updatetime=NOW()", [$uid, $key]) === false) {
            throw new \RuntimeException('key_write_failed');
        }
        $stored = $DB->getColumn('SELECT callback_key FROM pre_user_mepay WHERE uid=?', [$uid]);
        if (!is_string($stored) || !preg_match('/\A[0-9a-f]{32}\z/D', $stored)) { throw new \RuntimeException('key_read_failed'); }
        return $stored;
    }
    public static function getPayUrl($uid, $payType) {
        if (!in_array($payType, ['alipay', 'wxpay', 'qqpay'], true)) { return ''; }
        $g = self::getGlobalConfig();
        $u = self::getUserConfig($uid);
        $field = $payType . '_url';
        if ((int) ($u['status'] ?? 0) === 1 && (int) $g['user_can_config'] === 1 && !empty($u[$field])) { return self::validateUrl($u[$field]); }
        return (int) $g['force_user_config'] === 1 ? '' : self::validateUrl($g[$field]);
    }
    public static function getCallbackUrl($uid) {
        return self::baseUrl() . '/api/report/index.php';
    }
    private static function baseUrl(): string {
        $host = getenv('LICENSE_HOST') ?: '';
        if ($host === '') { throw new \RuntimeException('site_host_not_configured'); }
        return 'https://' . $host;
    }
    public static function verifyCallbackKey($uid, $key) {
        $u = self::getUserConfig($uid);
        return is_string($key) && $key !== '' && (int) ($u['status'] ?? 0) === 1 && hash_equals((string) ($u['callback_key'] ?? ''), $key);
    }
    public static function verifyGlobalCallbackKey($key) {
        $g = self::getGlobalConfig();
        return is_string($key) && $key !== '' && hash_equals($g['callback_key'], $key);
    }
    public static function getForwarderConfig($uid) {
        $uid = (int) $uid;
        $g = self::getGlobalConfig();
        $key = $uid > 0 ? self::ensureUserCallbackKey($uid) : self::ensureGlobalCallbackKey();
        return ['url' => self::baseUrl(), 'pid' => 'api/report/index.php', 'uid' => $uid, 'key' => $key,
            'version' => 2, 'sign_algorithm' => 'HMAC-SHA256', 'sign_header' => 'X-Mepay-Signature',
            'sign_prefix' => "mepay.v2\n", 'requires_trade_no' => true];
    }
    public static function getForwarderConfigBase64($uid) { return base64_encode(json_encode(self::getForwarderConfig($uid), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)); }
}
