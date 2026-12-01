<?php
declare(strict_types=1);

namespace lib\security;

require_once __DIR__ . '/CallbackVerifier.php';
require_once __DIR__ . '/AtomicDatabase.php';
require_once __DIR__ . '/PaymentContext.php';

final class MepayCallbackService
{
    public function __construct(private object $db) {}

    public function signingKey(int $uid): string
    {
        if ((string) $this->db->getColumn("SELECT v FROM pre_config WHERE k='mepay_protocol_version'") !== '2') {
            return '';
        }
        if ($uid === 0) {
            return (string) $this->db->getColumn("SELECT v FROM pre_config WHERE k='mepay_callback_key'");
        }
        return (string) $this->db->getColumn('SELECT callback_key FROM pre_user_mepay WHERE uid=? AND status=1', [$uid]);
    }

    /** $complete must use the supplied adapter, including every legacy balance write. */
    public function accept(array $event, callable $complete): array
    {
        $db = new AtomicDatabase($this->db);
        $hash = CallbackVerifier::identityHash($event);
        $db->beginTransaction();
        try {
            $row = $db->getRow('SELECT * FROM pre_order WHERE trade_no=? FOR UPDATE', [$event['trade_no']]);
            if (!is_array($row)) {
                throw new CallbackException('order_not_found', 409);
            }
            if ($event['uid'] > 0 && (int) $row['uid'] !== $event['uid']) {
                throw new CallbackException('order_owner_mismatch', 409);
            }
            // A merchant-held collector key must never authorize a platform recharge or membership purchase.
            if ($event['uid'] > 0 && (int) $row['tid'] !== 3) {
                throw new CallbackException('collector_scope_mismatch', 409);
            }
            $binding = $db->getRow('SELECT * FROM pre_mepay_order_binding WHERE trade_no=? FOR UPDATE', [$row['trade_no']]);
            if (!$binding || (int) $binding['scope_uid'] !== $event['uid'] || $binding['pay_type'] !== $event['pay_type'] ||
                CallbackVerifier::amountToCents($binding['amount']) !== CallbackVerifier::amountToCents($event['amount'])) {
                throw new CallbackException('collection_binding_mismatch', 409);
            }
            $prior = $db->getRow('SELECT * FROM pre_mepay_event WHERE scope_uid=? AND event_id=?', [$event['uid'], $event['event_id']]);
            if ($prior) {
                if (!hash_equals($prior['content_hash'], $hash) || (int) $row['status'] !== 1) {
                    throw new CallbackException('event_conflict', 409);
                }
                $db->finish();
                return ['duplicate' => true, 'trade_no' => $row['trade_no']];
            }
            if ((int) $row['status'] !== 0) {
                throw new CallbackException('order_not_pending', 409);
            }
            if (CallbackVerifier::amountToCents($row['realmoney']) !== CallbackVerifier::amountToCents($event['amount'])) {
                throw new CallbackException('order_amount_mismatch', 409);
            }
            $type = $db->getColumn('SELECT name FROM pre_type WHERE id=?', [$row['type']]);
            if (!is_string($type) || $type !== $event['pay_type']) {
                throw new CallbackException('order_type_mismatch', 409);
            }
            $channel = $db->getRow('SELECT * FROM pre_channel WHERE id=?', [$row['channel']]);
            if (!$channel || $channel['plugin'] !== 'mepay' || (int) $channel['status'] !== 1 || (int) $channel['type'] !== (int) $row['type']) {
                throw new CallbackException('order_channel_mismatch', 409);
            }
            if ((int) ($row['subchannel'] ?? 0) > 0) {
                $sub = $db->getRow('SELECT * FROM pre_subchannel WHERE id=?', [$row['subchannel']]);
                if (!$sub || (int) $sub['channel'] !== (int) $row['channel'] || (int) $sub['uid'] !== (int) $row['uid'] || (int) $sub['status'] !== 1) {
                    throw new CallbackException('order_subchannel_mismatch', 409);
                }
            }
            $created = strtotime($row['addtime']);
            if ($created === false || $event['paid_at'] < $created - 5 || $event['paid_at'] > (int) $binding['expires_at']) {
                throw new CallbackException('order_payment_time_mismatch', 409);
            }
            // One event, one provider transaction, and one order across all callback entry points.
            $db->exec('INSERT INTO pre_mepay_event (scope_uid,event_id,transaction_id,pay_type,trade_no,content_hash,paid_at) VALUES (?,?,?,?,?,?,?)',
                [$event['uid'], $event['event_id'], $event['transaction_id'], $event['pay_type'], $row['trade_no'], $hash, $event['paid_at']]);
            PaymentContext::enter($db, $row['trade_no']);
            try { $result = $complete($db, $row, $event); }
            finally { PaymentContext::leave(); }
            $status = $db->getRow('SELECT status,api_trade_no FROM pre_order WHERE trade_no=?', [$row['trade_no']]);
            if ($result === false || !$status || (int) $status['status'] !== 1 || $status['api_trade_no'] !== $event['transaction_id']) {
                throw new \RuntimeException('order_completion_failed');
            }
            $db->finish();
            return ['duplicate' => false, 'trade_no' => $row['trade_no']];
        } catch (\Throwable $e) {
            try { $db->abort(); } catch (\Throwable $ignored) {}
            if ($e instanceof \PDOException && (string) $e->getCode() === '23000') {
                throw new CallbackException('payment_identity_already_used', 409);
            }
            throw $e;
        }
    }
}
