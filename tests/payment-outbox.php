<?php
declare(strict_types=1);
require __DIR__ . '/payment-test-bootstrap.php';
require ROOT . 'includes/security/OutboxWorker.php';
use lib\security\AtomicDatabase;
use lib\security\CallbackTransport;
use lib\security\OutboxWorker;
use lib\security\PaymentContext;
use lib\security\PaymentOutbox;

$n = 0;
function pass(bool $ok, string $label): void { global $n; if (!$ok) { throw new RuntimeException('FAILED: '.$label); } ++$n; echo 'PASS ', $label,"\n"; }
function fails(callable $fn, string $label): void { $caught=false;try{$fn();}catch(Throwable $e){$caught=true;}pass($caught,$label); }
function balance(int $uid=1): string { global $DB;return $DB->getColumn('SELECT money FROM pre_user WHERE uid=?',[$uid]); }
function plus(string $money, string $delta): string { return bcadd($money,$delta,2); }
function row(int $id, array $change=[]): array {
    global $DB;
    $r=array_merge(['trade_no'=>'20261130'.str_pad((string)$id,11,'0',STR_PAD_LEFT),'out_trade_no'=>'generic-'.$id,
       'uid'=>1,'tid'=>0,'type'=>1,'channel'=>2,'name'=>'fixture','money'=>'10.00','realmoney'=>'10.00','getmoney'=>'9.00',
       'addtime'=>date('Y-m-d H:i:s'),'date'=>date('Y-m-d'),'status'=>0,'notify_url'=>'http://receiver:8081/notify',
       'return_url'=>'https://merchant.example.test/return','param'=>'','subchannel'=>0,'settle'=>0,'combine'=>0,
       'profits'=>0,'profits2'=>0,'version'=>0,'pay_mode'=>0],$change);
    if($DB->insert('order',$r)===false){throw new RuntimeException('fixture_failed');}
    $r['typename']='alipay';$r['typeshowname']='Alipay';$r['plugin']='alipay';return $r;
}
function countRows(string $table,string $trade): int { global $DB;return(int)$DB->getColumn('SELECT COUNT(*) FROM pre_'.$table.' WHERE trade_no=?',[$trade]); }
function deliveryCount(string $trade): int { global $DB;return(int)$DB->getColumn('SELECT COALESCE(SUM(requests),0) FROM _test_delivery WHERE trade_no=?',[$trade]); }
function finishPending(): void {
    global $DB;
    $w=new OutboxWorker($DB,new CallbackTransport(true));
    for($i=0;$i<100;$i++){if(!$w->runOne()){break;}}
}

$DB->exec("UPDATE pre_channel SET plugin='alipay',mode=0,config='{}' WHERE id=2");
$real=$DB;
$base=balance();$r=row(100);
processNotify($r,'sdk-100','buyer-100','bill-100','bill-mch-100');
pass(balance()===plus($base,'9.00'),'non-mepay platform income credited');
pass(countRows('record',$r['trade_no'])===1 && countRows('payment_completion',$r['trade_no'])===1,'one completion and one ledger record');
pass(countRows('payment_outbox',$r['trade_no'])===1,'merchant event committed with payment');
$snapshot=json_decode($DB->getColumn('SELECT payload FROM pre_payment_outbox WHERE trade_no=?',[$r['trade_no']]),true)['order'];
pass($snapshot['bill_trade_no']==='bill-100' && $snapshot['buyer']==='buyer-100','merchant snapshot preserves provider bill and buyer metadata');
pass(deliveryCount($r['trade_no'])===0,'payment callback performs no merchant I/O');
$stale=$r;$stale['getmoney']='999.00';$stale['uid']=2;
processNotify($stale,'sdk-100');
pass(balance()===plus($base,'9.00') && countRows('record',$r['trade_no'])===1,'duplicate and stale callback do not credit twice');
pass(countRows('payment_outbox',$r['trade_no'])===1,'duplicate callback does not create another notification');

$r=row(101);$base=balance();
$DB=new class($real){
    public function __construct(private object $inner){}
    public function __call($name,$args){
        if($name==='exec' && str_starts_with($args[0],'INSERT INTO pre_payment_completion')){throw new Error('injected_after_enqueue');}
        return $this->inner->$name(...$args);
    }
    public function __get($key){return $this->inner->$key;}
};
fails(static fn()=>processNotify($r,'sdk-101'),'crash after notification enqueue rolls back payment');
$DB=$real;
pass((int)$DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?',[$r['trade_no']])===0,'late crash preserves pending order');
pass(balance()===$base && countRows('record',$r['trade_no'])===0,'late crash rolls back original balance and ledger');
pass(countRows('payment_outbox',$r['trade_no'])===0 && deliveryCount($r['trade_no'])===0,'rolled-back notification is neither visible nor delivered');
processNotify($r,'sdk-101');
pass(balance()===plus($base,'9.00') && countRows('record',$r['trade_no'])===1,'retry after crash credits once');

$r=row(102);$base=balance();
$DB=new class($real){
    public function __construct(private object $inner){}
    public function __call($name,$args){
        if($name==='exec' && str_starts_with($args[0],'INSERT INTO pre_payment_outbox')){return false;}
        return $this->inner->$name(...$args);
    }
    public function __get($key){return $this->inner->$key;}
};
fails(static fn()=>processNotify($r,'sdk-102'),'outbox insert failure aborts accounting');
$DB=$real;
pass(balance()===$base && countRows('record',$r['trade_no'])===0 && countRows('payment_outbox',$r['trade_no'])===0,'queue failure leaves no partial ledger');
processNotify($r,'sdk-102');
pass(balance()===plus($base,'9.00'),'queue failure retry succeeds once');

$r=row(103,['status'=>4]);$base=balance();processNotify($r,'sdk-103');
pass(balance()===plus($base,'9.00'),'status-4 verified callback accounts atomically');
$r=row(104,['tid'=>2,'param'=>json_encode(['uid'=>2])]);$base=balance(2);processNotify($r,'sdk-104');
pass(balance(2)===plus($base,'9.00'),'platform recharge reaches the intended account');
processNotify($r,'sdk-104');
pass(balance(2)===plus($base,'9.00'),'recharge duplicate is idempotent');
$r=row(105);$base=balance();$bad=$r;$bad['getmoney']='500.00';$bad['uid']=2;processNotify($bad,'sdk-105');
pass(balance()===plus($base,'9.00'),'callback amounts and owner use authoritative locked row');
$r=row(107);$base=balance();
fails(static fn()=>\lib\Payment::processOrder(true,$r,'sdk-107'),'unwrapped legacy static entry rejected before status write');
pass(balance()===$base && (int)$DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?',[$r['trade_no']])===0,'unsafe direct call leaves funds and status intact');
fails(static fn()=>\processOrder($r,true),'unwrapped global accounting entry is blocked');
pass(balance()===$base && countRows('record',$r['trade_no'])===0,'direct global accounting changes no funds or ledger');
$late=row(108,['notify_url'=>'']);$base=balance();processNotify($late,null);
processNotify($late,'late-sdk-108','late-buyer');
pass(balance()===plus($base,'9.00') && countRows('record',$late['trade_no'])===1,'late metadata callback does not repeat accounting');
$meta=$DB->getRow('SELECT api_trade_no,buyer FROM pre_order WHERE trade_no=?',[$late['trade_no']]);
pass($meta['api_trade_no']==='late-sdk-108' && $meta['buyer']==='late-buyer','late provider transaction and buyer are preserved after first completion');
pass($DB->getColumn('SELECT api_trade_no FROM pre_payment_completion WHERE trade_no=?',[$late['trade_no']])==='late-sdk-108','completion marker gains late provider metadata without a second completion');
finishPending();
$observed=$DB->getRow('SELECT * FROM _test_delivery WHERE trade_no=?',[$r0='2026113000000000100']);
pass((int)($observed['observed_status']??-1)===1,'recipient observes committed paid order');
pass((int)$DB->getColumn('SELECT notify FROM pre_order WHERE trade_no=?',[$r0])===0,'only successful delivery clears notify flag');

$r=row(110,['notify_url'=>'http://receiver:8081/notify?fixture_mode=fail']);processNotify($r,'sdk-110');$paid=balance();
$w=new OutboxWorker($DB,new CallbackTransport(true),3);$result=$w->runOne();
pass($result['status']==='pending','HTTP failure schedules notification retry');
pass(balance()===$paid && countRows('record',$r['trade_no'])===1,'delivery failure does not touch payment accounting');
$q=$DB->getRow('SELECT * FROM pre_payment_outbox WHERE trade_no=?',[$r['trade_no']]);
pass((int)$q['attempts']===1 && $q['last_http_status']==503 && $q['last_error']==='merchant_ack_failed','failed delivery persists bounded metadata');
for($i=0;$i<2;$i++){$DB->exec('UPDATE pre_payment_outbox SET available_at=NOW() WHERE id=?',[$q['id']]);$result=$w->runOne();}
pass($result['status']==='dead','retry exhaustion goes to dead-letter state');
pass(balance()===$paid && countRows('record',$r['trade_no'])===1,'repeated delivery failures never reapply income');

$r=row(111,['notify_url'=>'http://receiver:8081/notify?fixture_mode=not_ack']);processNotify($r,'sdk-111');
$result=(new OutboxWorker($DB,new CallbackTransport(true),1))->runOne();
pass($result['status']==='dead','substring not-success is not accepted as acknowledgment');

$r=row(112);processNotify($r,'sdk-112');$paid=balance();$w=new OutboxWorker($DB,new CallbackTransport(true));
$lease=$w->claim();$second=new OutboxWorker($DB,new CallbackTransport(true));
pass($second->claim()===null,'second worker does not claim a live lease');
$urls=creat_callback(json_decode($lease['payload'],true)['order']);
pass((new CallbackTransport(true))->send($urls['notify'],$lease['event_id'])['ok'],'simulate remote acknowledgment before worker death');
$DB->exec('UPDATE pre_payment_outbox SET locked_until=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE id=?',[$lease['id']]);
$result=$second->runOne();
pass($result['status']==='done','expired worker lease is recovered');
$d=$DB->getRow('SELECT * FROM _test_delivery WHERE event_id=?',[$lease['event_id']]);
pass((int)$d['requests']===2 && (int)$d['fulfillments']===1,'stable event ID supports recipient idempotency across redelivery');
pass($w->deliver($lease)['status']==='stale' && deliveryCount($r['trade_no'])===2,'stale worker cannot deliver or overwrite current owner');
pass(balance()===$paid && countRows('record',$r['trade_no'])===1,'lease recovery does not repeat ledger operations');

$r=row(113,['notify_url'=>'http://receiver:8081/notify?fixture_mode=slow']);processNotify($r,'sdk-113');
$free=$DB->db->inTransaction()===false;$w=new OutboxWorker($DB,new CallbackTransport(true));$w->runOne();
pass($free && !$DB->db->inTransaction(),'slow external callback holds no payment transaction');
$r=row(114);processNotify($r,'sdk-114');
$tx=new AtomicDatabase($DB);$tx->beginTransaction();
fails(static fn()=>(new OutboxWorker($tx,new CallbackTransport(true)))->runOne(),'worker refuses delivery inside a transaction');$tx->abort();
pass(deliveryCount($r['trade_no'])===0,'blocked worker performs no network I/O');finishPending();
fails(static fn()=>(new CallbackTransport())->send('http://127.0.0.1/','event'),'production transport requires HTTPS');
fails(static fn()=>(new CallbackTransport())->send('https://127.0.0.1/','event'),'production transport rejects private destinations');
fails(static fn()=>(new CallbackTransport())->send('https://[::ffff:127.0.0.1]/','event'),'mapped IPv6 loopback is blocked before I/O');
fails(static fn()=>(new CallbackTransport())->send('https://[2002:7f00:1::]/','event'),'6to4 embedded loopback is blocked before I/O');
fails(static fn()=>(new CallbackTransport())->send('https://100.64.0.1/','event'),'shared address space is blocked before I/O');
fails(static fn()=>(new CallbackTransport())->send('https://198.18.0.1/','event'),'benchmark address space is blocked before I/O');
$publicCheck=new ReflectionMethod(CallbackTransport::class,'publicAddress');$publicCheck->setAccessible(true);
pass($publicCheck->invoke(null,'8.8.8.8') && $publicCheck->invoke(null,'2606:4700:4700::1111'),'public IPv4 and IPv6 remain valid transport destinations');

$r=row(115,['notify_url'=>'']);$tx=new AtomicDatabase($DB);$tx->beginTransaction();PaymentContext::enter($tx,$r['trade_no']);
$original=$DB;$DB=$tx;
try {
    fails(static fn()=>get_curl('https://unexpected.example.test/'),'unclassified network I/O in accounting fails closed');
    fails(static fn()=>$tx->exec('CREATE TABLE fixture_bad_ddl (id int)'),'implicit-commit DDL is blocked');
    get_curl('http://127.0.0.1/api.php?act=refundapi',http_build_query(['trade_no'=>$r['trade_no']]));
    $tx->commit();
}finally{PaymentContext::leave();$DB=$original;}
pass((string)$DB->getColumn("SELECT status FROM pre_payment_outbox WHERE trade_no=? AND kind='financial_review'",[$r['trade_no']])==='held','legacy automatic-refund effect is held, never blindly retried');
pass((new OutboxWorker($DB,new CallbackTransport(true)))->claim()===null,'held financial effect is not claimed by notification workers');

$DB->exec("UPDATE pre_user SET email='notice@example.test',msgconfig=? WHERE uid=1",[serialize(['order'=>2])]);$conf['msgconfig_order']='1';
$r=row(116,['notify_url'=>'']);$tx=new AtomicDatabase($DB);$tx->beginTransaction();PaymentContext::enter($tx,$r['trade_no']);$DB=$tx;
try { \lib\MsgNotice::send('order',1,['trade_no'=>$r['trade_no'],'money'=>'10.00','name'=>'fixture','type'=>'Alipay','time'=>date('c')]);send_mail('notice@example.test','fixture','queued');$tx->commit(); }
finally { PaymentContext::leave();$DB=$original; }
pass(countRows('payment_outbox',$r['trade_no'])===2,'email and message transport are queued, not called inline');
pass(deliveryCount($r['trade_no'])===0,'message routing performs no merchant I/O');
$conf['msgconfig_order']='0';
$DB->exec("UPDATE pre_user SET msgconfig=NULL WHERE uid=1");
row(130); // Reserved for multi-process concurrency verification by the runner.
echo 'PAYMENT OUTBOX TESTS: ',$n," passed\n";
