<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Shanghai');
define('ROOT', dirname(__DIR__) . '/www/');
define('SYSTEM_ROOT', ROOT . 'includes/');
define('PLUGIN_ROOT', ROOT . 'plugins/');
define('IN_CRONLITE', true);
define('SYS_KEY', 'regression-fixture-key');
spl_autoload_register(static function ($name) {
    if (strncmp($name, 'lib\\', 4) === 0) {
        $file = ROOT . 'includes/' . str_replace('\\', '/', $name) . '.php';
        if (is_file($file)) { require_once $file; }
    }
});
require ROOT . 'config.php';
require ROOT . 'includes/security/MepayCallbackService.php';
require ROOT . 'includes/functions.php';
use lib\security\MepayCallbackService;
use lib\security\CallbackVerifier;
$DB = new \lib\PdoHelper($dbconfig);
$conf = [];
foreach ($DB->getAll('SELECT k,v FROM pre_config') as $r) { $conf[$r['k']] = $r['v']; }
$conf = array_merge($conf, ['black_payact' => '0', 'invite_mode' => '0', 'invite_open' => '0', 'siteurl' => 'https://pay.example.test/',
    'localurl' => 'http://127.0.0.1:1/', 'sitename' => 'test', 'sign_type' => '0']);
$siteurl = 'https://pay.example.test/';
$CACHE = new class { public function read($k) { return false; } public function save(...$a) { return true; } public function delete(...$a) { return true; } };
$channel = ['id' => 1, 'plugin' => 'mepay', 'mode' => 1, 'costrate' => 0, 'daytop' => 0, 'daymaxorder' => 0];
$DB->exec("INSERT INTO pre_user (uid,`key`,money,status) VALUES (1,?,100.00,1),(2,?,100.00,1)", [bin2hex(random_bytes(16)), bin2hex(random_bytes(16))]);
$DB->exec("INSERT INTO pre_channel (id,type,plugin,name,status,mode,config) VALUES (1,1,'mepay','fixture',1,1,'{}'),(2,1,'other','other',1,0,'{}')");
$DB->exec("REPLACE INTO pre_config (k,v) VALUES ('mepay_open','1'),('mepay_order_expire','5'),('mepay_user_can_config','1')");
$secret = bin2hex(random_bytes(16));
$DB->exec('INSERT INTO pre_user_mepay (uid,callback_key,status,alipay_url) VALUES (1,?,1,?)', [$secret, 'https://pay.example.test/receive']);
$service = new MepayCallbackService($DB);
$passed = 0;
function verifyTest(bool $ok, string $name): void {
    global $passed;
    if (!$ok) { throw new RuntimeException('FAILED: ' . $name); }
    ++$passed; echo 'PASS ', $name, "\n";
}
function expectedFailure(callable $fn, string $name): void {
    $failed = false; try { $fn(); } catch (Throwable $e) { $failed = true; }
    verifyTest($failed, $name);
}
$DB->exec("REPLACE INTO pre_config (k,v) VALUES ('mepay_protocol_version','0')");
verifyTest($service->signingKey(1) === '', 'legacy keys stay disabled before rotation migration');
$DB->exec("REPLACE INTO pre_config (k,v) VALUES ('mepay_protocol_version','2')");
verifyTest($service->signingKey(1) === $secret, 'v2 marker enables freshly provisioned key');
$userKey = \lib\MepayManager::ensureUserCallbackKey(2);
verifyTest($userKey === \lib\MepayManager::ensureUserCallbackKey(2), 'collector key initialization is stable');
$forwarder = \lib\MepayManager::getForwarderConfig(0);
verifyTest($forwarder['key'] === \lib\MepayManager::getForwarderConfig(0)['key'], 'global key export does not rotate valid key');
verifyTest($forwarder['version'] === 2 && $forwarder['sign_algorithm'] === 'HMAC-SHA256' && !isset($forwarder['secret']), 'collector export advertises v2 without shared salt');
verifyTest(strpos(\lib\MepayManager::getCallbackUrl(1), '?') === false, 'callback URL carries no credentials');
function fixture(int $id, array $changes = [], bool $bind = true): array {
    global $DB;
    $trade = '20261130' . str_pad((string) $id, 11, '0', STR_PAD_LEFT);
    $row = array_merge(['trade_no' => $trade, 'out_trade_no' => 'fixture-' . $id, 'uid' => 1, 'tid' => 3, 'type' => 1,
        'channel' => 1, 'name' => 'fixture', 'money' => '10.00', 'realmoney' => '10.00', 'getmoney' => '9.00',
        'addtime' => date('Y-m-d H:i:s', time() - 10), 'date' => date('Y-m-d'), 'status' => 0, 'notify_url' => '', 'return_url' => '/',
        'param' => '', 'subchannel' => 0, 'settle' => 0, 'combine' => 0, 'profits' => 0, 'profits2' => 0, 'version' => 0, 'pay_mode' => 0], $changes);
    if ($DB->insert('order', $row) === false) { throw new RuntimeException('fixture_order_failed'); }
    if ($bind) {
        $DB->exec('INSERT INTO pre_mepay_order_binding (trade_no,scope_uid,pay_type,amount,pay_url_hash,expires_at) VALUES (?,1,?,?,?,?)',
            [$trade, 'alipay', $row['realmoney'], hash('sha256', 'https://pay.example.test/receive'), time() + 290]);
    }
    return ['version' => 2, 'uid' => 1, 'event_id' => 'event-' . $id, 'transaction_id' => 'provider-' . $id,
        'timestamp' => time(), 'paid_at' => time(), 'trade_no' => $trade, 'amount' => '10.00', 'pay_type' => 'alipay', 'status' => 'SUCCESS'];
}
$complete = static function ($atomic, $row, $event) use (&$DB, &$channel) {
    $original = $DB; $DB = $atomic;
    try {
        $row['typename'] = 'alipay'; $row['typeshowname'] = '支付宝'; $row['plugin'] = 'mepay';
        return \lib\Payment::processOrder(true, $row, $event['transaction_id']);
    } finally { $DB = $original; }
};
$event = fixture(1);
$raw = json_encode($event);
verifyTest(CallbackVerifier::verify($raw, hash_hmac('sha256', "mepay.v2\n" . $raw, $secret), [$service, 'signingKey']) === $event, 'database collector key verification');
$r = $service->accept($event, $complete);
verifyTest(!$r['duplicate'], 'original encrypted Payment processing succeeds');
verifyTest($DB->getColumn('SELECT money FROM pre_user WHERE uid=1') === '99.00', 'self-collection charges fee exactly once');
verifyTest((int) $DB->getColumn('SELECT COUNT(*) FROM pre_record WHERE trade_no=?', [$event['trade_no']]) === 1, 'original balance record preserved');
verifyTest((int) $DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?', [$event['trade_no']]) === 1, 'order marked paid');
$r = $service->accept($event, $complete);
verifyTest($r['duplicate'] && $DB->getColumn('SELECT money FROM pre_user WHERE uid=1') === '99.00', 'duplicate callback idempotent');
$changed = $event; $changed['amount'] = '10.01';
expectedFailure(static fn() => $service->accept($changed, $complete), 'event tampering rejected');
$event = fixture(2); $event['uid'] = 2;
expectedFailure(static fn() => $service->accept($event, $complete), 'cross-user callback rejected');
$event = fixture(3); $event['amount'] = '10.01';
expectedFailure(static fn() => $service->accept($event, $complete), 'one-cent mismatch rejected');
$event = fixture(4); $event['pay_type'] = 'wxpay';
expectedFailure(static fn() => $service->accept($event, $complete), 'wrong payment type rejected');
$event = fixture(5, ['channel' => 2]);
expectedFailure(static fn() => $service->accept($event, $complete), 'non-mepay channel rejected');
$event = fixture(6, ['tid' => 2]);
expectedFailure(static fn() => $service->accept($event, $complete), 'merchant key does not authorize recharge');
$event = fixture(7, [], false);
expectedFailure(static fn() => $service->accept($event, $complete), 'legacy unbound order rejected');
$event = fixture(8); $event['paid_at'] = time() + 1000;
expectedFailure(static fn() => $service->accept($event, $complete), 'receipt outside order window rejected');
$event = fixture(9); $event['transaction_id'] = 'provider-1';
expectedFailure(static fn() => $service->accept($event, $complete), 'provider receipt reuse rejected');
$event = fixture(10);
$crash = static function ($db, $row, $ev) {
    $db->exec('UPDATE pre_order SET status=1,api_trade_no=? WHERE trade_no=?', [$ev['transaction_id'], $row['trade_no']]);
    $db->beginTransaction();
    $db->exec('UPDATE pre_user SET money=money+500 WHERE uid=?', [$row['uid']]);
    $db->commit();
    throw new Error('injected_after_balance_update');
};
expectedFailure(static fn() => $service->accept($event, $crash), 'injected crash aborts outer transaction');
verifyTest((int) $DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?', [$event['trade_no']]) === 0, 'crash rolls back status');
verifyTest($DB->getColumn('SELECT money FROM pre_user WHERE uid=1') === '99.00', 'crash rolls back nested balance commit');
verifyTest((int) $DB->getColumn('SELECT COUNT(*) FROM pre_mepay_event WHERE trade_no=?', [$event['trade_no']]) === 0, 'crash does not consume event');
verifyTest(!$service->accept($event, $complete)['duplicate'], 'retry after crash processes successfully');
$event = fixture(11);
$rollback = static function ($db, $row, $ev) {
    $db->exec('UPDATE pre_order SET status=1,api_trade_no=? WHERE trade_no=?', [$ev['transaction_id'], $row['trade_no']]);
    $db->beginTransaction(); $db->rollBack(); return true;
};
expectedFailure(static fn() => $service->accept($event, $rollback), 'swallowed nested rollback poisons outer transaction');
verifyTest((int) $DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?', [$event['trade_no']]) === 0, 'nested rollback preserves pending order');
$event = fixture(12, ['subchannel' => 99]);
expectedFailure(static fn() => $service->accept($event, $complete), 'missing subchannel rejected');
$DB->exec('UPDATE pre_channel SET status=0 WHERE id=1'); $event = fixture(13);
expectedFailure(static fn() => $service->accept($event, $complete), 'disabled channel rejected');
$DB->exec('UPDATE pre_channel SET status=1 WHERE id=1');
$event = fixture(14); $event['uid'] = 0;
expectedFailure(static fn() => $service->accept($event, $complete), 'global key does not cross collector binding');
// Checkout creates a binding once; repeated submit leaves the amount unchanged.
$order = $DB->getRow('SELECT * FROM pre_order WHERE trade_no=?', [fixture(20, [], false)['trade_no']]);
$order['typename'] = 'alipay';
$r = \lib\payment\Mepay::mapi();
verifyTest($r['type'] === 'qrcode', 'new checkout binds collector');
$r = \lib\payment\Mepay::mapi();
verifyTest($r['type'] === 'qrcode' && $DB->getColumn('SELECT realmoney FROM pre_order WHERE trade_no=?', [$order['trade_no']]) === '10.00', 'repeat checkout does not mutate payable amount');
// Keep two fixture orders ready for concurrent and HTTP regression tests.
fixture(30); fixture(31);
echo 'INTEGRATION TESTS: ', $passed, " passed\n";
