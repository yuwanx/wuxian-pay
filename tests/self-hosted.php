<?php
declare(strict_types=1);
$root=dirname(__DIR__).'/www';
require $root.'/includes/security/LicenseVerifier.php';
require $root.'/includes/security/CallbackVerifier.php';
require $root.'/includes/lib/Authorization.php';
require $root.'/includes/lib/SecureCore.php';
require $root.'/includes/lib/ProCheck.php';
use lib\security\LicenseVerifier as L;
use lib\security\CallbackVerifier as C;
$n=0;
function ok(bool $yes,string $name): void { global $n;if(!$yes){throw new RuntimeException('FAILED: '.$name);}++$n;echo 'PASS ',$name,"\n"; }
function rejects(callable $fn,string $name): void { $yes=false;try{$fn();}catch(Throwable $e){$yes=true;}ok($yes,$name); }
function processOrder($row) { return \lib\SecureCore::quickCheck(null); }
$dir=sys_get_temp_dir().'/self-hosted-test-'.bin2hex(random_bytes(8));mkdir($dir,0700);
try {
    putenv('APP_DEPLOYMENT_MODE');putenv('APP_HOST');putenv('LICENSE_HOST=pay.example.test:8443');
    putenv('LICENSE_PUBLIC_KEY_FILE='.$dir.'/missing-public.pem');putenv('LICENSE_FILE='.$dir.'/license.json');putenv('LICENSE_VERIFY_URL=');
    ok(L::mode()==='signed','default remains signed mode');
    $_GET['APP_DEPLOYMENT_MODE']='self_hosted';$_POST['APP_DEPLOYMENT_MODE']='self_hosted';
    $_COOKIE['APP_DEPLOYMENT_MODE']='self_hosted';$_SERVER['HTTP_APP_DEPLOYMENT_MODE']='self_hosted';
    ok(L::mode()==='signed' && !L::valid(),'request fields cannot select self-hosted mode');
    putenv('APP_DEPLOYMENT_MODE=self_hosted');putenv('APP_HOST=pay.example.test:8443');
    ok(L::mode()==='self_hosted','explicit trusted environment selects self-hosted mode');
    ok(L::valid(),'self-hosted requires no issuer key or lease');
    $claims=L::requireValid();
    ok($claims['mode']==='self_hosted' && $claims['expires_at']===0,'local capabilities have no lease expiration');
    ok($claims['subject']==='' && $claims['dealer_user']==='','software mode creates no authenticated user identity');
    ok(\lib\SecureCore::verifyPayment(),'local software capability gate available');
    ok(\lib\ProCheck::verify(),'self-hosted software features available');
    ok(\lib\Authorization::verifyTripleMatch('','pay.example.test:8443')['pass'],'no software purchaser or dealer is required');
    ok(!\lib\Authorization::verifyTripleMatch('','other.example.test')['pass'],'host routing check remains independent of licensing');
    $status=\lib\SecureCore::getStatus(null);
    ok($status['mode']==='self_hosted' && !$status['cached'],'status explicitly reports local mode, not a signed cache');
    putenv('LICENSE_VERIFY_URL=https://127.0.0.1:1/unused');
    ok(L::claims(true)['mode']==='self_hosted','refresh in self-hosted mode never calls an issuer');
    ok(\lib\Authorization::forceVerify() && \lib\ProCheck::forceRefresh(),'legacy refresh facades use local mode');
    file_put_contents($dir.'/license.json','{"status":"valid","subject":"forged-owner"}');
    ok(L::claims()['subject']==='','forged cached identity has no effect in local mode');
    rejects(static fn()=>L::import('{"status":"valid"}'),'self-hosted does not create or import fake leases');
    rejects(static fn()=>processOrder(['trade_no'=>'fixture']),'self-hosted still enforces atomic accounting admission');
    $event=['version'=>2,'uid'=>1,'event_id'=>'self-hosted-event','transaction_id'=>'self-hosted-receipt',
        'timestamp'=>time(),'paid_at'=>time(),'trade_no'=>'2026113000000000001','amount'=>'10.00','pay_type'=>'alipay','status'=>'SUCCESS'];
    $key=bin2hex(random_bytes(16));$lookup=static fn(int $uid)=>$key;$raw=json_encode($event);
    rejects(static fn()=>C::verify($raw,'',$lookup),'empty payment signature is still rejected');
    rejects(static fn()=>C::verify($raw,str_repeat('0',64),$lookup),'invalid payment signature is still rejected');
    ok(C::verify($raw,hash_hmac('sha256',"mepay.v2\n".$raw,$key),$lookup)===$event,'valid payment proof remains independent of software mode');
    $event['timestamp']=time()-500;$old=json_encode($event);
    rejects(static fn()=>C::verify($old,hash_hmac('sha256',"mepay.v2\n".$old,$key),$lookup),'old payment proof is still rejected');
    putenv('APP_DEPLOYMENT_MODE=unexpected');
    rejects(static fn()=>L::mode(),'unknown environment mode fails closed');
    ok(!L::valid(),'unknown mode does not enable software capabilities');
    putenv('APP_DEPLOYMENT_MODE=signed');putenv('LICENSE_VERIFY_URL=');
    ok(!L::valid(),'switching back to signed mode restores the signature requirement');
} finally {
    if(is_file($dir.'/license.json')){unlink($dir.'/license.json');}rmdir($dir);
}
echo 'SELF-HOSTED TESTS: ',$n," passed\n";
