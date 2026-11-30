<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotRowsInterface;

/**
 * Snapshot rows in memory, keyed by store and hash, with a count of every question and every write
 */
class SnapshotRowsFake implements SnapshotRowsInterface
{
    /**
     * @var array<string, array{revision: int, document: string, created_at: int}>
     */
    public array $rows = [];

    /**
     * @var int
     */
    public int $queries = 0;

    /**
     * @var int
     */
    public int $inserts = 0;

    /**
     * @param int $now the time a new row is stored at
     */
    public function __construct(private readonly int $now = 1767225600)
    {
    }

    public function has(int $storeId, string $hash): bool
    {
        ++$this->queries;

        return isset($this->rows[$this->key($storeId, $hash)]);
    }

    public function add(int $storeId, string $hash, int $revision, string $document): void
    {
        ++$this->queries;
        $key = $this->key($storeId, $hash);
        if (isset($this->rows[$key])) {
            return;
        }
        ++$this->inserts;
        $this->rows[$key] = ['revision' => $revision, 'document' => $document, 'created_at' => $this->now];
    }

    public function find(int $storeId, string $hash): ?array
    {
        ++$this->queries;

        return $this->rows[$this->key($storeId, $hash)] ?? null;
    }

    /**
     * The key a row is kept under
     */
    public function key(int $storeId, string $hash): string
    {
        return $storeId . ':' . $hash;
    }
}
