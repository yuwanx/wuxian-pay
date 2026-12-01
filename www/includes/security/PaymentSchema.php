<?php
declare(strict_types=1);
namespace lib\security;

final class PaymentSchema
{
    public static function assertTransactional(\PDO $pdo, string $prefix): void
    {
        $seen=[];
        foreach ($pdo->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'") as $row) {
            if (!str_starts_with($row['TABLE_NAME'], $prefix . '_')) { continue; }
            if (strtoupper((string)$row['ENGINE']) !== 'INNODB') { throw new \RuntimeException('payment_tables_require_innodb'); }
            $seen[$row['TABLE_NAME']]=true;
        }
        // Do not certify a partially imported installation as transaction-ready.
        foreach (['order','user','record','config','payment_completion','payment_outbox'] as $table) {
            if (!isset($seen[$prefix . '_' . $table])) { throw new \RuntimeException('payment_schema_incomplete'); }
        }
    }
}
