<?php

declare(strict_types=1);

namespace CalmDaily\Database;

use mysqli_result;

final class DbResult
{
    public function __construct(private readonly ?mysqli_result $res)
    {
    }

    /**
     * @return array<string, mixed>|false
     */
    public function fetch(): array|false
    {
        if ($this->res === null) {
            return false;
        }

        $row = $this->res->fetch_assoc();
        return $row ?: false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAll(): array
    {
        if ($this->res === null) {
            return [];
        }

        $rows = [];
        while ($row = $this->res->fetch_assoc()) {
            $rows[] = $row;
        }

        return $rows;
    }
}
