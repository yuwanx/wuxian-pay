<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Shanghai');
$_SERVER += ['REMOTE_ADDR'=>'127.0.0.1','HTTP_USER_AGENT'=>'Mozilla/5.0 Regression Browser',
    'HTTP_HOST'=>'pay.example.test:8443','HTTPS'=>'on','REQUEST_METHOD'=>'GET',
    'REQUEST_URI'=>'/pay/return/fixture/','SCRIPT_NAME'=>'/pay.php'];
define('ROOT', dirname(__DIR__) . '/www/');
define('SYSTEM_ROOT', ROOT . 'includes/');
define('PLUGIN_ROOT', ROOT . 'plugins/');
define('IN_CRONLITE', true);
define('SYS_KEY', 'regression-fixture-key');
spl_autoload_register(static function (string $name): void {
    if (strncmp($name, 'lib\\', 4) === 0) {
        $f = ROOT . 'includes/' . str_replace('\\', '/', $name) . '.php';
        if (is_file($f)) { require_once $f; }
    }
});
require ROOT . 'config.php';
if (defined('TEST_LEGACY_FUNCTIONS')) {
    require __DIR__ . '/fixtures/BaselineSecureCore.php';
    require ROOT . 'includes/legacy/functions.php';
    require ROOT . 'includes/legacy/MsgNotice.php';
} else { require ROOT . 'includes/functions.php'; }
$DB = new \lib\PdoHelper($dbconfig);
$conf = [];
foreach ($DB->getAll('SELECT k,v FROM pre_config') as $c) { $conf[$c['k']] = $c['v']; }
$conf = array_merge($conf, ['black_payact' => '0', 'invite_mode' => '0', 'invite_open' => '0', 'proxy' => '0',
    'localurl' => 'http://127.0.0.1:1/', 'sitename' => 'fixture', 'sign_type' => '0', 'voicenotice' => '0', 'notifyordername'=>'1']);
$siteurl = 'https://pay.example.test/';
$CACHE = new class { public function read($key) { return false; } public function save(...$args) { return true; } public function delete(...$args) { return true; } };
$channel = ['id' => 2, 'plugin' => 'alipay', 'mode' => 0, 'costrate' => 0, 'daytop' => 0, 'daymaxorder' => 0];
