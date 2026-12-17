<?php

declare(strict_types=1);

namespace CalmDaily\Database;

use mysqli_result;
use mysqli_stmt;
use RuntimeException;

final class DbStatement
{
    /** @var list<array<string, mixed>>|null */
    private ?array $lastResultRows = null;

    public function __construct(private readonly mysqli_stmt $stmt)
    {
    }

    /**
     * @param list<mixed> $params
     */
    public function execute(array $params = []): void
    {
        $this->lastResultRows = null;

        if ($params !== []) {
            if (!$this->stmt->execute($params)) {
                throw new RuntimeException('db execute failed: ' . $this->stmt->error);
            }
            return;
        }

        if (!$this->stmt->execute()) {
            throw new RuntimeException('db execute failed: ' . $this->stmt->error);
        }
    }

    /**
     * @return array<string, mixed>|false
     */
    public function fetch(): array|false
    {
        $rows = $this->fetchAll();
        return $rows[0] ?? false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAll(): array
    {
        if ($this->lastResultRows !== null) {
            return $this->lastResultRows;
        }

        $result = $this->stmt->get_result();
        if (!($result instanceof mysqli_result)) {
            $this->lastResultRows = [];
            return $this->lastResultRows;
        }

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $this->lastResultRows = $rows;

        return $this->lastResultRows;
    }
}
