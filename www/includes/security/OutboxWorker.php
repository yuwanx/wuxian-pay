<?php
declare(strict_types=1);
namespace lib\security;
require_once __DIR__ . '/CallbackTransport.php';

final class OutboxWorker
{
    public function __construct(private object $db, private $transport = null, private int $maxAttempts = 8)
    {
        $this->transport ??= new CallbackTransport();
    }
    private function outsideTransaction(): void
    {
        if ($this->db instanceof AtomicDatabase || $this->db->db->inTransaction()) {
            throw new \RuntimeException('outbox_delivery_inside_transaction');
        }
    }
    public function claim(): ?array
    {
        $this->outsideTransaction();
        $this->db->beginTransaction();
        try {
            $row = $this->db->getRow("SELECT * FROM pre_payment_outbox WHERE (status='pending' AND available_at<=NOW()) OR (status='running' AND locked_until<NOW()) ORDER BY id LIMIT 1 FOR UPDATE");
            if (!$row) { $this->db->commit(); return null; }
            if ((int) $row['attempts'] >= $this->maxAttempts) {
                $this->db->exec("UPDATE pre_payment_outbox SET status='dead',lock_token=NULL,locked_until=NULL,last_error='attempts_exhausted' WHERE id=?", [$row['id']]);
                $this->db->commit(); return null;
            }
            $token = bin2hex(random_bytes(32));
            $this->db->exec("UPDATE pre_payment_outbox SET status='running',attempts=attempts+1,lock_token=?,locked_until=DATE_ADD(NOW(),INTERVAL 120 SECOND) WHERE id=?", [$token, $row['id']]);
            $this->db->commit();
            $row['lock_token'] = $token; $row['attempts'] = (int) $row['attempts'] + 1;
            return $row;
        } catch (\Throwable $e) { if ($this->db->db->inTransaction()) { $this->db->rollBack(); } throw $e; }
    }
    public function runOne(): ?array
    {
        $row = $this->claim();
        return $row ? $this->deliver($row) : null;
    }
    public function deliver(array $row): array
    {
        $this->outsideTransaction();
        $owned = $this->db->getRow("SELECT id FROM pre_payment_outbox WHERE id=? AND status='running' AND lock_token=? AND locked_until>NOW()", [$row['id'], $row['lock_token']]);
        if (!$owned) { return ['id' => $row['id'], 'status' => 'stale']; }
        $http = null; $error = null;
        try {
            $payload = json_decode($row['payload'], true, 12, JSON_THROW_ON_ERROR);
            if ($row['kind'] === 'merchant_notify') {
                $urls = \creat_callback($payload['order']);
                $result = $this->transport->send($urls['notify'], $row['event_id']);
                $http = $result['http_status'] ?? null;
                if (($result['ok'] ?? false) !== true) { throw new \RuntimeException('merchant_ack_failed'); }
            } elseif ($row['kind'] === 'mail') {
                if (\send_mail($payload['to'], $payload['subject'], $payload['body']) !== true) { throw new \RuntimeException('mail_delivery_failed'); }
            } elseif ($row['kind'] === 'sms') {
                $result = \send_sms_common($payload['phone'], $payload['template'], $payload['params']);
                if ($result === false || is_string($result)) { throw new \RuntimeException('sms_delivery_failed'); }
            } elseif ($row['kind'] === 'message_call') {
                if (!in_array($payload['method'] ?? '', ['send_mail_msg','send_robot_msg','send_voice','send_wechat_tplmsg','robot_webhook'], true)) {
                    throw new \RuntimeException('message_method_invalid');
                }
                $m = new \ReflectionMethod('lib\\MsgNotice', $payload['method']);
                $m->setAccessible(true);
                $result = $m->invokeArgs(null, $payload['args']);
                if ($result === false || is_string($result)) { throw new \RuntimeException('message_delivery_failed'); }
            } else { throw new \RuntimeException('outbox_kind_invalid'); }
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $error = preg_match('/\A[a-z0-9_]{1,100}\z/D', $message) ? $message : 'delivery_exception';
        }
        $this->outsideTransaction();
        $this->db->beginTransaction();
        try {
            if ($error === null) {
                $n = $this->db->exec("UPDATE pre_payment_outbox SET status='done',payload='{}',delivered_at=NOW(),locked_until=NULL,lock_token=NULL,last_error=NULL,last_http_status=? WHERE id=? AND status='running' AND lock_token=?", [$http, $row['id'], $row['lock_token']]);
                if ($n === 1 && $row['kind'] === 'merchant_notify' && $row['trade_no']) {
                    $this->db->exec('UPDATE pre_order SET notify=0,notifytime=NULL WHERE trade_no=?', [$row['trade_no']]);
                }
                $status = $n === 1 ? 'done' : 'stale';
            } else {
                $status = $row['attempts'] >= $this->maxAttempts ? 'dead' : 'pending';
                $delay = min(3600, 5 * (2 ** min(10, $row['attempts'] - 1)));
                $n = $this->db->exec("UPDATE pre_payment_outbox SET status=?,available_at=DATE_ADD(NOW(),INTERVAL {$delay} SECOND),locked_until=NULL,lock_token=NULL,last_error=?,last_http_status=? WHERE id=? AND status='running' AND lock_token=?", [$status, $error, $http, $row['id'], $row['lock_token']]);
                if ($n !== 1) { $status = 'stale'; }
            }
            $this->db->commit();
            return ['id' => $row['id'], 'status' => $status, 'http_status' => $http];
        } catch (\Throwable $e) { if ($this->db->db->inTransaction()) { $this->db->rollBack(); } throw $e; }
    }
}
