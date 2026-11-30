<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackerRowsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCategoryRowsInterface;

/**
 * A tracker table held in memory as the rows a matcher reads; records every category it was asked about
 */
class TrackerRowsFake implements DeclaredTrackerRowsInterface, TrackerCategoryRowsInterface
{
    /**
     * @var list<string>
     */
    public array $askedCategories = [];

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

    public function namesCategory(string $categoryCode): bool
    {
        $this->askedCategories[] = $categoryCode;
        foreach ($this->rows as $row) {
            if ($row['category_code'] === $categoryCode) {
                return true;
            }
        }

        return false;
    }
}
