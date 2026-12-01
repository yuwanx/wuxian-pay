<?php
declare(strict_types=1);
define('TEST_LEGACY_FUNCTIONS', true);
require __DIR__ . '/payment-test-bootstrap.php';
require ROOT . 'includes/security/AtomicDatabase.php';
$real = $DB;
$DB->exec('CREATE TABLE IF NOT EXISTS _test_delivery (event_id varchar(100) PRIMARY KEY,trade_no varchar(19),requests int NOT NULL,fulfillments int NOT NULL,observed_status int,observed_money decimal(10,2)) ENGINE=InnoDB');
$DB->exec("INSERT INTO pre_user (uid,`key`,money,status) VALUES (900,?,100.00,1)", [bin2hex(random_bytes(16))]);
$DB->exec("INSERT INTO pre_channel (id,type,plugin,name,status,mode,config) VALUES (900,1,'alipay','legacy-fixture',1,0,'{}')");
$channel['id'] = 900;
function legacyRow(string $trade): array {
    global $DB;
    $r = ['trade_no'=>$trade,'out_trade_no'=>'legacy-'.$trade,'uid'=>900,'tid'=>0,'type'=>1,'channel'=>900,'name'=>'fixture',
        'money'=>'10.00','realmoney'=>'10.00','getmoney'=>'9.00','addtime'=>date('Y-m-d H:i:s'),'date'=>date('Y-m-d'),
        'status'=>0,'notify_url'=>'http://receiver:8081/notify','return_url'=>'/','param'=>'','subchannel'=>0,'settle'=>0,
        'combine'=>0,'profits'=>0,'profits2'=>0,'version'=>0,'pay_mode'=>0];
    $DB->insert('order',$r); $r['typename']='alipay';$r['typeshowname']='Alipay';$r['plugin']='alipay';return $r;
}
$first = legacyRow('2026113090000000001');
$DB = new class($real) {
    public function __construct(private object $db) {}
    public function __call($name,$args) {
        if ($name==='insert' && $args[0]==='record') { throw new RuntimeException('injected_ledger_failure'); }
        return $this->db->$name(...$args);
    }
    public function __get($name) { return $this->db->$name; }
};
try { \lib\Payment::processOrder(true,$first,'legacy-1'); } catch (Throwable $ignored) {}
$DB=$real;
$one=['status'=>(int)$DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?',[$first['trade_no']]),
      'money'=>$DB->getColumn('SELECT money FROM pre_user WHERE uid=900'),
      'ledger'=>(int)$DB->getColumn('SELECT COUNT(*) FROM pre_record WHERE trade_no=?',[$first['trade_no']])];
if ($one!==['status'=>1,'money'=>'100.00','ledger'=>0]) { throw new RuntimeException('legacy_accounting_repro_did_not_match'); }
$second=legacyRow('2026113090000000002');
$tx=new \lib\security\AtomicDatabase($real);$tx->beginTransaction();$DB=$tx;
try { \lib\Payment::processOrder(true,$second,'legacy-2'); throw new Error('injected_after_notification'); }
catch(Throwable $e) { $tx->abort(); }
$DB=$real;
$del=$DB->getRow('SELECT * FROM _test_delivery WHERE trade_no=?',[$second['trade_no']]);
$two=['final_status'=>(int)$DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?',[$second['trade_no']]),
      'final_money'=>$DB->getColumn('SELECT money FROM pre_user WHERE uid=900'),
      'delivered'=>(int)($del['fulfillments']??0),'recipient_observed_status'=>(int)($del['observed_status']??-1)];
if ($two!==['final_status'=>0,'final_money'=>'100.00','delivered'=>1,'recipient_observed_status'=>0]) { throw new RuntimeException('legacy_notification_repro_did_not_match'); }
echo 'REPRO_RESULT ', json_encode(['status_before_ledger'=>$one,'notification_before_commit'=>$two,
    'legacy_functions_sha256'=>hash_file('sha256',ROOT.'includes/legacy/functions.php'),
    'payment_sha256'=>hash_file('sha256',ROOT.'includes/lib/Payment.php')]),"\n";
$DB->exec('DELETE FROM pre_order WHERE uid=900');$DB->exec('DELETE FROM pre_user WHERE uid=900');$DB->exec('DELETE FROM pre_channel WHERE id=900');
