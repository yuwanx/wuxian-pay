<?php
/**
 * 全新系统种子脚本 —— 容器首次启动时由 docker-entrypoint-initdb.d 之外的
 * 方式执行一次（见 install.sh / docker-compose 的 seed 服务）。
 *
 * 职责：
 *   1. 生成随机管理员账号与密码
 *   2. 生成随机 syskey / cronkey / csrf_token / 码支付回调密钥
 *   3. 生成一套全新的平台 RSA 密钥对（不沿用任何旧密钥）
 *   4. 把管理员凭据写入 /var/www/html/INSTALL-CREDENTIALS.txt
 *
 * 幂等：已生成过（syskey 非空）就跳过，不会覆盖。
 */

declare(strict_types=1);

const CRED_FILE = '/run/bootstrap/INSTALL-CREDENTIALS.txt';

function out(string $s): void
{
    fwrite(STDOUT, $s . PHP_EOL);
}

function randStr(int $len, string $alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'): string
{
    $max = strlen($alphabet) - 1;
    $s = '';
    for ($i = 0; $i < $len; $i++) {
        $s .= $alphabet[random_int(0, $max)];
    }
    return $s;
}

function randKey32(): string
{
    return bin2hex(random_bytes(16));
}

// ---------------------------------------------------------------- 连接
$cfgFile = '/var/www/html/config.php';
if (!is_file($cfgFile)) {
    fwrite(STDERR, "config.php 不存在\n");
    exit(1);
}
include $cfgFile;

try {
    $dsn = "mysql:host={$dbconfig['host']};port={$dbconfig['port']};dbname={$dbconfig['dbname']};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbconfig['user'], $dbconfig['pwd'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, '数据库连接失败: ' . $e->getMessage() . "\n");
    exit(1);
}

$prefix = $dbconfig['dbqz'] ?? 'pay';
if (!preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,31}\z/D', $prefix)) { throw new RuntimeException('table_prefix_invalid'); }
$cfgTable = $prefix . '_config';
$lock = $pdo->prepare('SELECT GET_LOCK(?, 30)');
$lock->execute([$prefix . '_bootstrap']);
if ((int) $lock->fetchColumn() !== 1) { throw new RuntimeException('bootstrap_lock_failed'); }

// ---------------------------------------------------------------- 幂等检查
$existingSyskey = (string) $pdo->query(
    "SELECT v FROM `{$cfgTable}` WHERE k='syskey' LIMIT 1"
)->fetchColumn();

if ($existingSyskey !== '') {
    out('已初始化过（syskey 非空），跳过。');
    out('如需重置，执行：docker compose down -v && docker compose up -d');
    exit(0);
}

out('=== 开始生成全新密钥 ===');
require_once '/var/www/html/includes/security/PaymentSchema.php';
\lib\security\PaymentSchema::assertTransactional($pdo, $prefix);
$pdo->beginTransaction();

// ---------------------------------------------------------------- 生成
$adminUser  = 'admin' . randStr(4);
$adminPass  = randStr(14);
$payPass    = (string) random_int(100000, 999999);
$syskey     = randKey32();
$cronkey    = bin2hex(random_bytes(32));
$csrfToken  = bin2hex(random_bytes(32));
$mepayKey   = randKey32();

// 平台 RSA 2048 密钥对
$res = openssl_pkey_new([
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
]);
if ($res === false) {
    fwrite(STDERR, "RSA 密钥生成失败: " . openssl_error_string() . "\n");
    exit(1);
}

$privatePem = '';
if (!openssl_pkey_export($res, $privatePem)) { throw new RuntimeException('platform_key_export_failed'); }

$details = openssl_pkey_get_details($res);
$publicPem = $details['key'];

// 去掉 PEM 头尾，只留 base64（站点就是这么存的）
$stripPem = static function (string $pem): string {
    $pem = preg_replace('/-----[^-]+-----/', '', $pem);
    return preg_replace('/\s+/', '', $pem);
};

$privateB64 = $stripPem($privatePem);
$publicB64  = $stripPem($publicPem);

// ---------------------------------------------------------------- 写库
$updates = [
    'admin_user'          => $adminUser,
    'admin_pwd'           => md5($adminPass),
    'admin_paypwd'        => $payPass,
    'syskey'              => $syskey,
    'cronkey'             => $cronkey,
    'csrf_token'          => $csrfToken,
    'mepay_callback_key'  => $mepayKey,
    'mepay_protocol_version' => '2',
    'payment_atomic_version' => '1',
    'private_key'         => $privateB64,
    'public_key'          => $publicB64,
    'build'               => date('Y-m-d'),
    'version'             => '2052',
    'update'              => date('Y-m-d'),
];

$stmt = $pdo->prepare("REPLACE INTO `{$cfgTable}` SET k=:k, v=:v");

foreach ($updates as $k => $v) {
    $stmt->execute([':k' => $k, ':v' => $v]);
    out(sprintf('  %-20s 已写入', $k));
}

// 清掉可能存在的授权缓存键
$pdo->exec("DELETE FROM `{$cfgTable}` WHERE k IN ('sys_lic_v2','sys_lic_v2_t','sys_lic_denied','lic_fail_cnt','lic_fail_time')");

// 清空缓存表，避免旧配置被缓存命中
try {
    $pdo->exec("DELETE FROM `{$prefix}_cache`");
    out('  缓存表已清空');
} catch (Throwable $e) {
    // 表可能不存在，忽略
}

// ---------------------------------------------------------------- 安全口令
// 后台登录默认要求 6 位静态安全口令。表为空会导致首次登录必然失败，
// 所以这里生成一个并写入，同时把明文放进凭据文件。
$secEnabled = (int) $pdo->query(
    "SELECT config_value FROM `{$prefix}_admin_security_config`
      WHERE config_key='security_token_enabled' LIMIT 1"
)->fetchColumn();

$securityToken = null;

if ($secEnabled === 1) {
    $securityToken = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $salt = bin2hex(random_bytes(16));

    // 与 SecurityToken::hashToken 一致：sha256(salt.token.salt) 迭代 10000 次
    $hashed = hash('sha256', $salt . $securityToken . $salt);
    for ($i = 0; $i < 10000; $i++) {
        $hashed = hash('sha256', $hashed . $salt);
    }

    $tokenStmt = $pdo->prepare(
        "REPLACE INTO `{$prefix}_admin_security_token`
         SET admin_user=:u, token_type=1, token_secret=:s, token_salt=:salt,
             is_enabled=1, failed_attempts=0, created_time=NOW(), updated_time=NOW()"
    );
    $tokenStmt->execute([
        ':u'    => $adminUser,
        ':s'    => $hashed,
        ':salt' => $salt,
    ]);
    out('  安全口令          已生成');
}

// ---------------------------------------------------------------- 凭据文件
$now = date('Y-m-d H:i:s');
$secLine = $securityToken !== null
    ? $securityToken . '  （6 位静态口令，登录后台需要）'
    : '未启用';
$body = <<<TXT
无限支付 —— 全新安装凭据
生成时间: {$now}

============================================================
 后台登录
============================================================
   地址     : http://<你的域名或IP>:<端口>/admin/
   用户名   : {$adminUser}
   登录密码 : {$adminPass}
   支付密码 : {$payPass}
   安全口令 : {$secLine}

============================================================
 系统密钥（自动生成，勿外泄）
============================================================
   syskey               : {$syskey}
   cronkey              : {$cronkey}
   码支付回调密钥        : {$mepayKey}
   csrf_token           : {$csrfToken}

============================================================
 平台 RSA 密钥对（2048 位，全新生成）
============================================================
   私钥已写入数据库 pay_config.private_key
   公钥已写入数据库 pay_config.public_key
   用于商户 API 的签名与验签。

============================================================
 下一步
============================================================
   1. 登录后台，确认账号密码可用
   2. 修改登录密码与支付密码
   3. 配置支付通道（pay_channel 表为空）
   4. 如需对外服务，配置 HTTPS 反代

   本文件含明文密码，登录后请立即删除：
     rm private/bootstrap/INSTALL-CREDENTIALS.txt
============================================================

TXT;

if (!is_dir(dirname(CRED_FILE)) && !mkdir(dirname(CRED_FILE), 0700, true) && !is_dir(dirname(CRED_FILE))) {
    throw new RuntimeException('credential_directory_failed');
}
umask(0077);
if (file_put_contents(CRED_FILE, $body, LOCK_EX) === false) {
    throw new RuntimeException('credential_file_write_failed');
} else {
    @chmod(CRED_FILE, 0640);
    out('');
    out('凭据已写入 ' . CRED_FILE);
}
$pdo->commit();
$unlock = $pdo->prepare('SELECT RELEASE_LOCK(?)');
$unlock->execute([$prefix . '_bootstrap']);

out('');
out('=== 初始化完成 ===');
out('凭据仅写入安装目录 private/bootstrap/INSTALL-CREDENTIALS.txt。');


