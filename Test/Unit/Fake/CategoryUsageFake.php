<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\CategoryUsageInterface;

/**
 * Reports the codes it was given as used, and records every code it was asked about
 */
class CategoryUsageFake implements CategoryUsageInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param list<string> $usedCodes
     */
    public function __construct(private readonly array $usedCodes = [])
    {
    }

    public function isUsed(string $categoryCode): bool
    {
        $this->asked[] = $categoryCode;

        return in_array($categoryCode, $this->usedCodes, true);
    }
}
