<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake;

use Hryvinskyi\CookieConsent\Model\Record\RecordRowsInterface;

/**
 * The record rows in memory, keyed by consent id, counting every question asked
 *
 * @phpstan-import-type RecordRow from RecordRowsInterface
 */
class RecordRowsFake implements RecordRowsInterface
{
    /**
     * @var array<string, RecordRow>
     */
    public array $rows = [];

    /**
     * @var int
     */
    public int $queries = 0;

    public function insertUnlessPresent(array $row): bool
    {
        ++$this->queries;
        if (isset($this->rows[$row['consent_id']])) {
            return false;
        }
        $this->rows[$row['consent_id']] = $row;

        return true;
    }

    public function find(string $consentId, bool $lock = false): ?array
    {
        ++$this->queries;

        return $this->rows[$consentId] ?? null;
    }

    public function remove(string $consentId): bool
    {
        ++$this->queries;
        $found = isset($this->rows[$consentId]);
        unset($this->rows[$consentId]);

        return $found;
    }
}
