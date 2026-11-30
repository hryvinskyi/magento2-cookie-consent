<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\RuleCountsInterface;

/**
 * Blocking rules counted per category, as a test sets them
 */
class RuleCountsFake implements RuleCountsInterface
{
    /**
     * @param array<string, int> $counts
     */
    public function __construct(private readonly array $counts = [])
    {
    }

    public function countByCategory(): array
    {
        return $this->counts;
    }
}
