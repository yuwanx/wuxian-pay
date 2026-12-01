<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
set_time_limit(0);
define('PAYMENT_OUTBOX_DELIVERY', true);
$nosession = true;
$_SERVER['HTTP_HOST'] = getenv('LICENSE_HOST') ?: '';
$_SERVER['HTTPS'] = 'on';
$_SERVER['REQUEST_METHOD'] = 'GET';
chdir(__DIR__);
require __DIR__ . '/includes/common.php';
require_once __DIR__ . '/includes/security/OutboxWorker.php';
use lib\security\LicenseVerifier;
use lib\security\OutboxWorker;
$mode = $argv[1] ?? '--once';
try {
    if ((string) $DB->getColumn("SELECT v FROM pre_config WHERE k='payment_atomic_version'") !== '1') { throw new RuntimeException('payment_schema_migration_required'); }
    if ($mode === '--health') {
        LicenseVerifier::requireValid();
        $age = time() - (int) $DB->getColumn("SELECT v FROM pre_config WHERE k='payment_outbox_heartbeat'");
        exit($age >= 0 && $age <= 60 ? 0 : 1);
    }
    if ($mode === '--status') {
        echo json_encode(['counts' => $DB->getAll('SELECT status,COUNT(*) AS jobs FROM pre_payment_outbox GROUP BY status'),
            'attention' => $DB->getAll("SELECT id,trade_no,kind,status,attempts,last_error FROM pre_payment_outbox WHERE status IN ('dead','held') ORDER BY id DESC LIMIT 50")], JSON_PRETTY_PRINT), "\n";
        exit;
    }
    if ($mode === '--retry' && isset($argv[2]) && ctype_digit($argv[2])) {
        $n = $DB->exec("UPDATE pre_payment_outbox SET status='pending',attempts=0,available_at=NOW(),lock_token=NULL,locked_until=NULL WHERE id=? AND status='dead' AND kind<>'financial_review'", [$argv[2]]);
        echo json_encode(['requeued' => $n]), "\n"; exit;
    }
    if (!in_array($mode, ['--once','--loop','--drain'], true)) { throw new RuntimeException('worker_option_invalid'); }
    $budget = $mode === '--drain' ? max(1, min(1000, (int) ($argv[2] ?? 100))) : 1;
    $worker = new OutboxWorker($DB);
    $failures = 0;
    do {
        try {
            LicenseVerifier::requireValid();
            foreach ($DB->getAll('SELECT k,v FROM pre_config') as $c) { $conf[$c['k']] = $c['v']; }
            $conf['mail_timeout'] = min(30, max(5, (int) ($conf['mail_timeout'] ?? 30)));
            $result = $worker->runOne();
            $DB->exec("REPLACE INTO pre_config (k,v) VALUES ('payment_outbox_heartbeat',?)", [(string) time()]);
            $failures = 0;
            if ($result) { echo json_encode($result), "\n"; }
        } catch (Throwable $e) {
            if ($mode !== '--loop') { throw $e; }
            // Recreate a broken PDO connection through the service restart policy.
            if (++$failures >= 3) { throw $e; }
            fwrite(STDERR, "outbox: iteration_failed\n"); sleep(5); $result = null;
        }
        if ($mode === '--loop') { if (!$result) { usleep(500000); } }
        else { --$budget; }
    } while ($mode === '--loop' || ($budget > 0 && $result));
} catch (Throwable $e) { fwrite(STDERR, "outbox: command_failed\n"); exit(1); }
