<?php

declare(strict_types=1);

namespace CalmDaily\Database;

use Psr\Container\ContainerInterface;

/**
 * Lazy mysqli/Db bootstrap so public API can fall back to defaults when DB is down.
 */
final class DbProvider
{
    private ?Db $db = null;

    public function __construct(private readonly ContainerInterface $container)
    {
    }

    public function get(): Db
    {
        if ($this->db === null) {
            $this->db = $this->container->get(Db::class);
        }
        return $this->db;
    }
}
