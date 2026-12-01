<?php
declare(strict_types=1);
namespace lib\security;
require_once __DIR__ . '/PaymentContext.php';

final class PaymentOutbox
{
    public static function enqueue(string $kind, array $payload, ?string $trade = null, ?string $identity = null, bool $held = false): string
    {
        global $DB;
        $db = PaymentContext::db() ?? $DB;
        $trade ??= PaymentContext::trade();
        if (!in_array($kind, ['merchant_notify', 'message_call', 'mail', 'sms', 'financial_review'], true)) {
            throw new \InvalidArgumentException('outbox_kind_invalid');
        }
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (strlen($json) > 65536) { throw new \RuntimeException('outbox_payload_too_large'); }
        $scope = $trade !== null ? 'payment:' . $trade : 'standalone:' . bin2hex(random_bytes(16));
        $event = hash('sha256', $scope . ':' . $kind . ':' . ($identity ?? hash('sha256', $json)));
        $n = $db->exec('INSERT INTO pre_payment_outbox (event_id,trade_no,kind,payload,status) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE event_id=VALUES(event_id)',
            [$event, $trade, $kind, $json, $held ? 'held' : 'pending']);
        if ($n === false) { throw new \RuntimeException('outbox_write_failed'); }
        return $event;
    }

    public static function merchant(string $url): bool
    {
        global $DB;
        $trade = PaymentContext::trade();
        if ($trade === null) {
            $query = parse_url($url, PHP_URL_QUERY);
            parse_str(is_string($query) ? $query : '', $parts);
            $trade = is_string($parts['trade_no'] ?? null) ? $parts['trade_no'] : null;
        }
        if ($trade === null || !preg_match('/\A[A-Za-z0-9_-]{1,19}\z/D', $trade)) {
            throw new \RuntimeException('notification_order_identity_required');
        }
        $row = (PaymentContext::db() ?? $DB)->getRow('SELECT * FROM pre_order WHERE trade_no=?', [$trade]);
        if (!$row || !in_array((int) $row['status'], [1, 2, 3], true)) {
            throw new \RuntimeException('notification_requires_completed_order');
        }
        if (empty($row['notify_url'])) { return false; }
        $snapshot = [];
        foreach (['trade_no','uid','tid','type','domain','version','out_trade_no','api_trade_no','bill_trade_no','buyer','name','money','param','notify_url','return_url'] as $key) {
            $snapshot[$key] = $row[$key] ?? null;
        }
        // Regenerate signatures/timestamps at delivery, not at queue time.
        self::enqueue('merchant_notify', ['order' => $snapshot], $trade, 'merchant');
        // Queued is not delivered: only the worker acknowledges merchant success.
        return false;
    }
}
