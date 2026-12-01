<?php
declare(strict_types=1);
require __DIR__ . '/payment-test-bootstrap.php';
$trade='2026113000000000106';
$order=$DB->getRow('SELECT * FROM pre_order WHERE trade_no=?',[$trade]);
if (!$order) {
    $order=['trade_no'=>$trade,'out_trade_no'=>'browser-106','uid'=>1,'tid'=>0,'type'=>1,'channel'=>2,'name'=>'fixture',
        'money'=>'10.00','realmoney'=>'10.00','getmoney'=>'9.00','addtime'=>date('Y-m-d H:i:s'),'date'=>date('Y-m-d'),
        'status'=>0,'notify_url'=>'','return_url'=>'https://merchant.example.test/return','param'=>'','subchannel'=>0,
        'settle'=>0,'combine'=>0,'profits'=>0,'profits2'=>0,'version'=>0,'pay_mode'=>0];
    if ($DB->insert('order',$order)===false) { throw new RuntimeException('browser_fixture_failed'); }
}
$before=$DB->getColumn('SELECT money FROM pre_user WHERE uid=1');
$pending=(int)$order['status']===0;
// The retained legacy return page can legitimately exit from txprotect/redirect code.
// Verify the real connection after that exit as well, not only on normal return.
register_shutdown_function(static function() use ($trade,$before,$pending): void {
    global $DB;
    $money=$DB->getColumn('SELECT money FROM pre_user WHERE uid=1');
    $result=['paid'=>(int)$DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?',[$trade])===1,
        'outside_transaction'=>!$DB->db->inTransaction(),
        'correct_balance'=>$money===bcadd($before,$pending?'9.00':'0.00',2),
        'ledger'=>(int)$DB->getColumn('SELECT COUNT(*) FROM pre_record WHERE trade_no=?',[$trade]),
        'completion'=>(int)$DB->getColumn('SELECT COUNT(*) FROM pre_payment_completion WHERE trade_no=?',[$trade])];
    echo 'RETURN_RESULT ',json_encode($result),"\n";
});
processReturn($order,'sdk-106');
