<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Api\CategoryUsageInterface;

/**
 * A usage item a test contributes to the pool: it reports the codes it was given as used
 */
class FixedCategoryUsage implements CategoryUsageInterface
{
    /**
     * @param list<string> $usedCodes
     */
    public function __construct(private readonly array $usedCodes)
    {
    }

    /**
     * @inheritDoc
     */
    public function isUsed(string $categoryCode): bool
    {
        return in_array($categoryCode, $this->usedCodes, true);
    }
}
