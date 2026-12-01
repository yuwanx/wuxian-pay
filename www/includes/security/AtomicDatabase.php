<?php
declare(strict_types=1);

namespace lib\security;

/** Keep legacy nested balance transactions inside one outer order/event transaction. */
final class AtomicDatabase
{
    private int $depth = 0;
    private bool $aborted = false;

    public function __construct(private object $inner) {}
    public function depth(): int { return $this->depth; }

    public function beginTransaction(): bool
    {
        if ($this->depth === 0) {
            if ($this->inner->beginTransaction() !== true) {
                throw new \RuntimeException('transaction_begin_failed');
            }
        } else {
            $this->sql('SAVEPOINT mepay_' . $this->depth);
        }
        ++$this->depth;
        return true;
    }

    public function commit(): bool
    {
        if ($this->depth < 1 || $this->aborted) {
            throw new \RuntimeException('transaction_aborted');
        }
        if ($this->depth === 1) {
            if ($this->inner->commit() !== true) {
                throw new \RuntimeException('transaction_commit_failed');
            }
        } else {
            $this->sql('RELEASE SAVEPOINT mepay_' . ($this->depth - 1));
        }
        --$this->depth;
        return true;
    }

    public function rollBack(): bool
    {
        $this->aborted = true;
        if ($this->depth > 1) {
            $this->sql('ROLLBACK TO SAVEPOINT mepay_' . ($this->depth - 1));
            --$this->depth;
            return true;
        }
        if ($this->depth === 1) {
            $this->depth = 0;
            return $this->inner->rollBack();
        }
        return false;
    }

    public function abort(): void
    {
        if ($this->depth > 0) {
            $this->depth = 0;
            $this->inner->rollBack();
        }
    }

    public function finish(): void
    {
        if ($this->depth !== 1 || $this->aborted) {
            throw new \RuntimeException('transaction_unbalanced');
        }
        $this->commit();
    }

    public function transaction($action)
    {
        $this->beginTransaction();
        try {
            $result = $action($this);
            if ($result === false) {
                $this->rollBack();
            } else {
                $this->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            $this->abort();
            throw $e;
        }
    }

    private function sql(string $sql): void
    {
        if ($this->inner->exec($sql) === false) {
            throw new \RuntimeException('transaction_savepoint_failed');
        }
    }

    public function __call(string $name, array $args)
    {
        if (in_array(strtolower($name), ['exec', 'query'], true) && is_string($args[0] ?? null)) {
            $sql = preg_replace('~/\*.*?\*/|--[^\r\n]*(?:\r?\n|$)~s', ' ', $args[0]);
            if (preg_match('/\A\s*(?:CREATE|ALTER|DROP|TRUNCATE|RENAME|GRANT|REVOKE|LOCK|UNLOCK|COMMIT|ROLLBACK|BEGIN|START\s+TRANSACTION|SET\s+(?:SESSION\s+)?(?:autocommit|sql_log_bin))\b/i', $sql)) {
                throw new \RuntimeException('implicit_commit_statement_in_payment');
            }
        }
        $result = $this->inner->$name(...$args);
        if ($result === false && in_array(strtolower($name), ['exec', 'insert', 'update', 'delete', 'query'], true)) {
            throw new \RuntimeException('database_operation_failed');
        }
        return $result;
    }

    public function __get(string $name) { return $this->inner->$name; }
}
