<?php
declare(strict_types=1);
namespace lib\payment;

require_once dirname(__DIR__, 2) . '/security/MepayCallbackService.php';
require_once dirname(__DIR__, 2) . '/security/LicenseVerifier.php';
use lib\MepayManager;
use lib\Payment;
use lib\Channel;
use lib\security\CallbackVerifier;
use lib\security\CallbackException;
use lib\security\LicenseVerifier;
use lib\security\MepayCallbackService;

class Mepay
{
    public static $info = ['name' => 'mepay', 'showname' => '码支付', 'author' => '无限支付', 'link' => '',
        'types' => ['alipay', 'wxpay', 'qqpay'], 'transtypes' => '', 'inputs' => [], 'select' => null,
        'note' => '仅接受 v2 结构化到账回调。采集端须同步升级 HMAC-SHA256 协议。', 'bindwxmp' => false, 'bindwxa' => false];

    /** Bind the displayed amount, collector scope and collection URL once, before payment. */
    private static function preparePayment(): string
    {
        global $DB, $order, $channel;
        LicenseVerifier::requireValid();
        $cfg = MepayManager::getGlobalConfig();
        if ((int) $cfg['open'] !== 1 || (int) $cfg['protocol_version'] !== 2) { throw new \RuntimeException('mepay_disabled_or_migration_required'); }
        $payType = (string) ($order['typename'] ?? '');
        if (!in_array($payType, CallbackVerifier::TYPES, true)) { throw new \RuntimeException('pay_type_invalid'); }
        $field = $payType . '_url';
        $DB->beginTransaction();
        try {
            $stored = $DB->getRow('SELECT * FROM pre_order WHERE trade_no=? FOR UPDATE', [$order['trade_no']]);
            if (!$stored || (int) $stored['status'] !== 0) { throw new \RuntimeException('order_not_pending'); }
            CallbackVerifier::amountToCents($stored['realmoney']);
            $scope = 0;
            $url = (string) ($channel[$field] ?? '');
            if ($url === '' && (int) $cfg['force_user_config'] !== 1) { $url = $cfg[$field]; }
            if ($url === '') {
                $u = MepayManager::getUserConfig($stored['uid']);
                if ((int) $cfg['user_can_config'] === 1 && (int) ($u['status'] ?? 0) === 1) {
                    $url = (string) ($u[$field] ?? '');
                    $scope = (int) $stored['uid'];
                }
            }
            // A merchant collector is a self-collection channel, not proof of platform funds.
            if ($url === '' || ($scope > 0 && (int) $stored['tid'] !== 3)) { throw new \RuntimeException('collection_url_or_scope_invalid'); }
            $p = parse_url($url);
            if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme'] ?? ''), ['https', 'alipays', 'weixin', 'mqqapi'], true) ||
                isset($p['user']) || isset($p['pass']) || strlen($url) > 4096 || preg_match('/[\x00-\x20]/', $url)) {
                throw new \RuntimeException('collection_url_invalid');
            }
            $expires = strtotime($stored['addtime']) + max(1, min(1440, (int) $cfg['order_expire'])) * 60;
            if ($expires <= time()) { throw new \RuntimeException('order_expired'); }
            $binding = $DB->getRow('SELECT * FROM pre_mepay_order_binding WHERE trade_no=?', [$stored['trade_no']]);
            if ($binding) {
                if ((int) $binding['scope_uid'] !== $scope || $binding['pay_type'] !== $payType ||
                    $binding['amount'] !== $stored['realmoney'] || !hash_equals($binding['pay_url_hash'], hash('sha256', $url))) {
                    throw new \RuntimeException('collection_binding_changed');
                }
            } else {
                if ($DB->exec('INSERT INTO pre_mepay_order_binding (trade_no,scope_uid,pay_type,amount,pay_url_hash,expires_at) VALUES (?,?,?,?,?,?)',
                    [$stored['trade_no'], $scope, $payType, $stored['realmoney'], hash('sha256', $url), $expires]) !== 1) {
                    throw new \RuntimeException('collection_binding_write_failed');
                }
            }
            $order['realmoney'] = $stored['realmoney'];
            $order['mepay_expires_at'] = $binding ? (int) $binding['expires_at'] : $expires;
            $DB->commit();
            return $url;
        } catch (\Throwable $e) {
            try { $DB->rollBack(); } catch (\Throwable $ignored) {}
            throw $e;
        }
    }

    public static function submit() {
        global $order;
        try {
            self::preparePayment();
            return ['type' => 'jump', 'url' => '/pay/qrcode/' . rawurlencode((string) $order['trade_no']) . '/'];
        } catch (\Throwable $e) { return ['type' => 'error', 'msg' => '收款配置或订单校验未通过']; }
    }
    public static function mapi() {
        try { return ['type' => 'qrcode', 'url' => self::preparePayment()]; }
        catch (\Throwable $e) { return ['type' => 'error', 'msg' => '收款配置或订单校验未通过']; }
    }
    public static function alipay() { return self::submit(); }
    public static function wxpay() { return self::submit(); }
    public static function qqpay() { return self::submit(); }
    public static function qrcode() {
        global $siteurl, $cdnpublic, $order, $channel, $conf, $sitename, $ordername;
        $code_url = self::preparePayment();
        if (!defined('IN_PLUGIN')) { define('IN_PLUGIN', true); }
        require dirname(__DIR__, 2) . '/payment/mepay/pay.page.php';
        exit;
    }
    public static function qrcodepc() { return self::qrcode(); }

    public static function handleNotify() {
        global $DB, $channel;
        $event = null;
        try {
            LicenseVerifier::requireValid();
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { throw new CallbackException('post_required', 405); }
            $contentType = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
            if ($contentType !== 'application/json') { throw new CallbackException('json_content_type_required', 415); }
            foreach (['key', 'token', 'uid', 'trade_no', 'sign'] as $oldParam) {
                if (isset($_GET[$oldParam]) || isset($_POST[$oldParam])) { throw new CallbackException('legacy_parameters_not_supported'); }
            }
            $raw = file_get_contents('php://input', false, null, 0, CallbackVerifier::MAX_BODY_BYTES + 1);
            $service = new MepayCallbackService($DB);
            $event = CallbackVerifier::verify((string) $raw, (string) ($_SERVER['HTTP_X_MEPAY_SIGNATURE'] ?? ''), [$service, 'signingKey']);
            $cfg = MepayManager::getGlobalConfig();
            if ((int) $cfg['open'] !== 1) { throw new CallbackException('mepay_disabled', 403); }
            $result = $service->accept($event, static function ($atomic, $row, $event) use (&$DB, &$channel) {
                $originalDb = $DB;
                $originalChannel = $channel;
                $DB = $atomic;
                try {
                    $channel = (int) $row['subchannel'] > 0 ? Channel::getSub($row['subchannel']) : Channel::get($row['channel']);
                    if (!$channel || ($channel['plugin'] ?? '') !== 'mepay') { throw new \RuntimeException('effective_channel_invalid'); }
                    $row['typename'] = $event['pay_type'];
                    $row['typeshowname'] = ['alipay' => '支付宝', 'wxpay' => '微信', 'qqpay' => 'QQ钱包'][$event['pay_type']];
                    $row['plugin'] = 'mepay';
                    // Preserve the existing ledger/fee logic and FOR UPDATE state gate.
                    return \lib\security\PaymentCompletion::complete(true, $row, $event['transaction_id']);
                } finally {
                    $DB = $originalDb;
                    $channel = $originalChannel;
                }
            });
            self::logCallback($event, 1, $result['duplicate'] ? 'duplicate' : 'processed');
            return ['type' => 'html', 'data' => '{"code":0,"msg":"success"}'];
        } catch (CallbackException $e) {
            http_response_code($e->httpStatus);
            self::logCallback($event, 0, $e->getMessage());
            return ['type' => 'html', 'data' => json_encode(['code' => $e->httpStatus, 'msg' => $e->getMessage()])];
        } catch (\Throwable $e) {
            http_response_code(503);
            self::logCallback($event, 0, 'processing_failed');
            error_log('mepay: processing_failed [' . get_class($e) . ']');
            return ['type' => 'html', 'data' => '{"code":503,"msg":"processing_failed"}'];
        }
    }
    public static function notify() { return self::handleNotify(); }
    public static function return() {
        global $order;
        $url = \creat_callback($order);
        return ['type' => 'return', 'url' => $url['return']];
    }
    private static function logCallback(?array $event, int $status, string $reason): void {
        global $DB;
        try {
            $metadata = $event ? ['version' => 2, 'event_id' => $event['event_id'], 'transaction_hash' => hash('sha256', $event['transaction_id'])] : ['version' => 2];
            $DB->insert('mepay_callback_log', ['uid' => $event['uid'] ?? 0, 'content' => json_encode($metadata),
                'amount' => $event['amount'] ?? '0.00', 'pay_type' => $event['pay_type'] ?? '', 'matched_trade_no' => $event['trade_no'] ?? null,
                'status' => $status, 'error' => $reason, 'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 50)]);
        } catch (\Throwable $e) { error_log('mepay: audit_log_write_failed'); }
    }
}
