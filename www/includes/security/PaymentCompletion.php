<?php
declare(strict_types=1);
namespace lib\security;
require_once __DIR__ . '/AtomicDatabase.php';
require_once __DIR__ . '/PaymentContext.php';
require_once __DIR__ . '/LicenseVerifier.php';

final class PaymentCompletion
{
    public static function complete(bool $notify, array $provided, $apiTrade, $buyer = null, $billTrade = null, $billMerchantTrade = null, $endTime = null)
    {
        global $DB, $channel;
        LicenseVerifier::requireValid();
        $trade = $provided['trade_no'] ?? null;
        if (!is_string($trade) || !preg_match('/\A[A-Za-z0-9_-]{1,19}\z/D', $trade)) {
            throw new \InvalidArgumentException('payment_order_identity_invalid');
        }
        if ((string) $DB->getColumn("SELECT v FROM pre_config WHERE k='payment_atomic_version'") !== '1') {
            throw new \RuntimeException('payment_schema_migration_required');
        }
        $original = $DB; $originalChannel = $channel;
        $db = $DB instanceof AtomicDatabase ? $DB : new AtomicDatabase($DB);
        $level = $db->depth();
        $db->beginTransaction();
        $DB = $db;
        $entered = false;
        try {
            $row = $db->getRow('SELECT * FROM pre_order WHERE trade_no=? FOR UPDATE', [$trade]);
            if (!$row) { throw new \RuntimeException('payment_order_not_found'); }
            if (isset($provided['settle']) && is_numeric($provided['settle']) && (int) $provided['settle'] >= 0 && (int) $provided['settle'] <= 255) {
                $row['settle'] = (int) $provided['settle'];
            }
            $pending = in_array((int) $row['status'], [0, 4], true);
            if ($pending) {
                PaymentContext::enter($db, $trade); $entered = true;
                $channel = (int) ($row['subchannel'] ?? 0) > 0 ? \lib\Channel::getSub($row['subchannel']) : \lib\Channel::get($row['channel']);
                if (!$channel) { throw new \RuntimeException('payment_channel_not_found'); }
                // Monetary fields/owner always come from the locked row, not the callback snapshot.
                foreach (['typename','typeshowname','plugin'] as $field) {
                    if (isset($provided[$field]) && is_scalar($provided[$field])) { $row[$field] = $provided[$field]; }
                }
                $row['typename'] ??= $db->getColumn('SELECT name FROM pre_type WHERE id=?', [$row['type']]);
                $row['typeshowname'] ??= $row['typename'];
                $row['plugin'] = $channel['plugin'];
                $result = \lib\Payment::processOrder(true, $row, $apiTrade, $buyer, $billTrade, $billMerchantTrade, $endTime);
                $fresh = $db->getRow('SELECT * FROM pre_order WHERE trade_no=?', [$trade]);
                if ($result === false || !$fresh || (int) $fresh['status'] !== 1) {
                    throw new \RuntimeException('payment_accounting_failed');
                }
                $db->exec('INSERT INTO pre_payment_completion (trade_no,api_trade_no,channel_id) VALUES (?,?,?)',
                    [$trade, (string) ($fresh['api_trade_no'] ?? ''), (int) $fresh['channel']]);
                if (empty($fresh['notify_url'])) {
                    $db->exec('UPDATE pre_order SET notify=0,notifytime=NULL WHERE trade_no=?', [$trade]);
                }
            } elseif (in_array((int)$row['status'], [1, 2, 3], true)) {
                // Preserve late provider metadata (e.g. a notify arriving after a
                // browser return without the provider transaction ID). The locked
                // final-state legacy branch updates metadata only, never accounts.
                if (\lib\Payment::processOrder(true, $row, $apiTrade, $buyer, $billTrade, $billMerchantTrade, $endTime) === false) {
                    throw new \RuntimeException('payment_metadata_update_failed');
                }
                $db->exec("UPDATE pre_payment_completion c JOIN pre_order o ON o.trade_no=c.trade_no SET c.api_trade_no=COALESCE(o.api_trade_no,'') WHERE c.trade_no=? AND c.api_trade_no=''", [$trade]);
            }
            if ($db->depth() !== $level + 1) { throw new \RuntimeException('payment_transaction_unbalanced'); }
            $db->commit();
        } catch (\Throwable $e) {
            try { $db->abort(); } catch (\Throwable $ignored) {}
            throw $e;
        } finally {
            if ($entered) { PaymentContext::leave(); }
            $DB = $original; $channel = $originalChannel;
        }
        if (!$notify) {
            // Browser output/redirects happen only after the accounting transaction committed.
            $row = $DB->getRow('SELECT * FROM pre_order WHERE trade_no=?', [$trade]);
            return \lib\Payment::processOrder(false, $row, $apiTrade, $buyer, $billTrade, $billMerchantTrade, $endTime);
        }
        return true;
    }
}
