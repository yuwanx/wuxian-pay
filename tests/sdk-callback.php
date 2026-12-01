<?php
declare(strict_types=1);
require __DIR__ . '/payment-test-bootstrap.php';
define('PAY_ROOT', PLUGIN_ROOT . 'epay/');
require PAY_ROOT . 'epay_plugin.php';
$trade='2026113000000000120';define('TRADE_NO',$trade);
$config=$DB->getColumn('SELECT config FROM pre_channel WHERE id=3');
if (!$config) {
    $config=json_encode(['appid'=>'fixture','appkey'=>bin2hex(random_bytes(16)),'appurl'=>'https://provider.example.test/']);
    $DB->exec("INSERT INTO pre_channel (id,type,plugin,name,status,mode,config) VALUES (3,1,'epay','sdk-fixture',1,0,?)",[$config]);
}
$channel=array_merge(['id'=>3,'plugin'=>'epay','mode'=>0],json_decode($config,true));
$order=$DB->getRow('SELECT * FROM pre_order WHERE trade_no=?',[$trade]);
if (!$order) {
    $order=['trade_no'=>$trade,'out_trade_no'=>'sdk-120','uid'=>1,'tid'=>0,'type'=>1,'channel'=>3,'name'=>'fixture',
        'money'=>'10.00','realmoney'=>'10.00','getmoney'=>'9.00','addtime'=>date('Y-m-d H:i:s'),'date'=>date('Y-m-d'),
        'status'=>0,'notify_url'=>'','return_url'=>'/','param'=>'','subchannel'=>0,'settle'=>0,'combine'=>0,'profits'=>0,'profits2'=>0,'version'=>0,'pay_mode'=>0];
    if ($DB->insert('order',$order)===false) { throw new RuntimeException('sdk_fixture_failed'); }
}
$_GET=[];
$_POST=['pid'=>'fixture','out_trade_no'=>$trade,'trade_no'=>'epay-sdk-120','trade_status'=>'TRADE_SUCCESS','money'=>'10.00','sign_type'=>'MD5'];
$toSign=$_POST;unset($toSign['sign_type']);ksort($toSign);
$content=implode('&',array_map(static fn($k,$v)=>$k.'='.$v,array_keys($toSign),$toSign));
$valid=($argv[1]??'')!=='bad';$_POST['sign']=$valid?md5($content.$channel['appkey']):'bad-signature';
$before=$DB->getColumn('SELECT money FROM pre_user WHERE uid=1');$pending=(int)$order['status']===0;
$n=0;
function sdkPass(bool $ok,string $name): void {global $n;if(!$ok){throw new RuntimeException('FAILED: '.$name);}++$n;echo 'PASS ',$name,"\n";}
$result=epay_plugin::notify();
sdkPass(($result['data']??'')===($valid?'success':'fail'),'original Epay SDK signature result');
sdkPass($DB->getColumn('SELECT money FROM pre_user WHERE uid=1')===bcadd($before,$valid&&$pending?'9.00':'0.00',2),'SDK callback credits once or leaves funds unchanged');
$expected=$valid?1:0;
sdkPass((int)$DB->getColumn('SELECT status FROM pre_order WHERE trade_no=?',[$trade])===$expected,'SDK payment status');
sdkPass((int)$DB->getColumn('SELECT COUNT(*) FROM pre_record WHERE trade_no=?',[$trade])===$expected,'SDK callback ledger count');
sdkPass((int)$DB->getColumn('SELECT COUNT(*) FROM pre_payment_completion WHERE trade_no=?',[$trade])===$expected,'SDK unified completion marker');
echo 'SDK CALLBACK TESTS: ',$n," passed\n";
