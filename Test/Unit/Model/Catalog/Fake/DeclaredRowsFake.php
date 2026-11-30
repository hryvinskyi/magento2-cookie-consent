<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackerRowsInterface;

/**
 * The tracker table's rows as a matcher reads them, given by the test; counts the reads
 */
class DeclaredRowsFake implements DeclaredTrackerRowsInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<array{pattern: string, storage_kind: string, category_code: string, is_required: bool}> $rows
     */
    public function __construct(private readonly array $rows = [])
    {
    }

    public function declared(): array
    {
        ++$this->reads;

        return $this->rows;
    }
}
