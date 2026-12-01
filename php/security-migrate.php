<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require '/var/www/html/config.php';
$prefix = $dbconfig['dbqz'];
if (!preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,31}\z/D', $prefix)) { throw new RuntimeException('table_prefix_invalid'); }
$pdo = new PDO("mysql:host={$dbconfig['host']};port={$dbconfig['port']};dbname={$dbconfig['dbname']};charset=utf8mb4",
    $dbconfig['user'], $dbconfig['pwd'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
$pdo->exec("DELETE FROM `{$prefix}_config` WHERE k='payment_atomic_version'");
$sql = file_get_contents('/opt/security-schema.sql');
if ($sql === false) { throw new RuntimeException('security_schema_missing'); }
$sql = str_replace('`pay_', '`' . $prefix . '_', $sql);
$pdo->exec($sql);
$outboxSchema = file_get_contents('/opt/payment-outbox-schema.sql');
if ($outboxSchema === false) { throw new RuntimeException('payment_outbox_schema_missing'); }
$pdo->exec(str_replace('`pay_', '`' . $prefix . '_', $outboxSchema));
require_once '/var/www/html/includes/security/PaymentSchema.php';
\lib\security\PaymentSchema::assertTransactional($pdo, $prefix);
$pdo->exec("REPLACE INTO `{$prefix}_config` (k,v) VALUES ('payment_atomic_version','1')");
// Explicit rotation only; never print key material into container logs.
if (in_array('--rotate-keys', $argv, true)) {
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare("REPLACE INTO `{$prefix}_config` (k,v) VALUES ('mepay_callback_key',?)");
        $q->execute([bin2hex(random_bytes(16))]);
        $q = $pdo->prepare("REPLACE INTO `{$prefix}_config` (k,v) VALUES ('cronkey',?)");
        $q->execute([bin2hex(random_bytes(32))]);
        $uids = $pdo->query("SELECT uid FROM `{$prefix}_user_mepay`")->fetchAll(PDO::FETCH_COLUMN);
        $q = $pdo->prepare("UPDATE `{$prefix}_user_mepay` SET callback_key=?,updatetime=NOW() WHERE uid=?");
        foreach ($uids as $uid) { $q->execute([bin2hex(random_bytes(16)), $uid]); }
        $pdo->exec("REPLACE INTO `{$prefix}_config` (k,v) VALUES ('mepay_protocol_version','2')");
        $pdo->exec("DELETE FROM `{$prefix}_cache`");
        $pdo->commit();
        echo "Callback and cron keys rotated. Export fresh collector configuration and update cron credentials.\n";
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}
echo "Security schema ready. Existing unbound pending orders must be recreated.\n";
