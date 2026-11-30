<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;

/**
 * A rule source that describes itself with the description given for each store, or throws for a store it was given
 * no description for
 */
class DescribingRuleSourceFake implements BlockingRuleSourceInterface, BlockingRuleSourceDescriptionInterface
{
    /**
     * @param string $code
     * @param array<int, RuleSourceDescriptionInterface> $descriptions store id to its description
     */
    public function __construct(private readonly string $code, private readonly array $descriptions)
    {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function rules(int $storeId): array
    {
        return [];
    }

    public function describe(int $storeId): RuleSourceDescriptionInterface
    {
        return $this->descriptions[$storeId]
            ?? throw new \RuntimeException('The source cannot describe store ' . $storeId . '.');
    }
}
