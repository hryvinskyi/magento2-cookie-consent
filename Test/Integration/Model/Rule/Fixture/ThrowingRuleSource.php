<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;

/**
 * A rule source a test contributes to the pool that fails whenever it is asked for rules
 */
class ThrowingRuleSource implements BlockingRuleSourceInterface
{
    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return 'failing';
    }

    /**
     * @inheritDoc
     */
    public function rules(int $storeId): array
    {
        throw new \RuntimeException('The source cannot read its own settings.');
    }
}
