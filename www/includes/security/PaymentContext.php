<?php
declare(strict_types=1);
namespace lib\security;

/** Request-local admission token. It never commits or sends anything at shutdown. */
final class PaymentContext
{
    private static ?object $db = null;
    private static ?string $trade = null;
    private static int $depth = 0;

    public static function enter(object $db, string $trade): void
    {
        if (self::$depth && (self::$db !== $db || self::$trade !== $trade)) {
            throw new \RuntimeException('cross_order_nested_payment');
        }
        self::$db = $db; self::$trade = $trade; ++self::$depth;
    }
    public static function leave(): void
    {
        if (--self::$depth <= 0) { self::$depth = 0; self::$db = null; self::$trade = null; }
    }
    public static function active(): bool { return self::$depth > 0; }
    public static function trade(): ?string { return self::$trade; }
    public static function db(): ?object { return self::$db; }

    public static function guardAccountingEntry($db): void
    {
        foreach (debug_backtrace(0, 7) as $frame) {
            if (empty($frame['class']) && strtolower((string)($frame['function'] ?? '')) === 'processorder') {
                $trade=$frame['args'][0]['trade_no'] ?? null;
                if (!self::active() || self::$db!==$db || !$db instanceof AtomicDatabase || $db->depth()<1 || $trade!==self::$trade) {
                    throw new \RuntimeException('atomic_accounting_entry_required');
                }
                return;
            }
        }
    }

    public static function guardLegacyEntry(): void
    {
        if (self::active()) { return; }
        foreach (debug_backtrace(0, 7) as $frame) {
            if (strtolower((string) ($frame['class'] ?? '')) === 'lib\\payment' &&
                strtolower((string) $frame['function']) === 'processorder') {
                $row = $frame['args'][1] ?? [];
                // Already-final return-page handling performs no payment accounting.
                if (!is_array($row) || in_array((int) ($row['status'] ?? 0), [0, 4], true)) {
                    throw new \RuntimeException('atomic_payment_entry_required');
                }
            }
        }
    }
}
