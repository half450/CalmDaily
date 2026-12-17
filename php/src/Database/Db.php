<?php

declare(strict_types=1);

namespace CalmDaily\Database;

use mysqli;
use mysqli_result;
use mysqli_stmt;
use RuntimeException;

final class Db
{
    private bool $inTx = false;

    public function __construct(
        private readonly mysqli $conn,
        string $timeZone = '+08:00',
    ) {
        $this->exec('SET NAMES utf8mb4');
        $stmt = $this->prepare('SET time_zone = ?');
        $stmt->execute([$timeZone]);
    }

    public function exec(string $sql): int
    {
        $sql = trim($sql);
        if ($sql === '') {
            return 0;
        }

        $this->conn->query($sql);
        return $this->conn->affected_rows;
    }

    public function query(string $sql): DbResult
    {
        $res = $this->conn->query($sql);
        if ($res === true) {
            return new DbResult(null);
        }
        if (!($res instanceof mysqli_result)) {
            throw new RuntimeException('db query failed: unexpected result');
        }

        return new DbResult($res);
    }

    public function prepare(string $sql): DbStatement
    {
        $stmt = $this->conn->prepare($sql);
        if (!($stmt instanceof mysqli_stmt)) {
            throw new RuntimeException('db prepare failed: ' . $this->conn->error);
        }

        return new DbStatement($stmt);
    }

    public function beginTransaction(): void
    {
        if ($this->inTx) {
            return;
        }
        $this->conn->begin_transaction();
        $this->inTx = true;
    }

    public function commit(): void
    {
        $this->conn->commit();
        $this->inTx = false;
    }

    public function rollBack(): void
    {
        $this->conn->rollback();
        $this->inTx = false;
    }

    public function inTransaction(): bool
    {
        return $this->inTx;
    }

    public function lastInsertId(): string
    {
        return (string) $this->conn->insert_id;
    }
}
