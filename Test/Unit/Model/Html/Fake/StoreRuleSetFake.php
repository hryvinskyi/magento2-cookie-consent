<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSetFactoryFake;

/**
 * The same rules for every store, built into the real rule set; or a store whose rules cannot be read
 *
 * Records every store asked for, by method.
 */
class StoreRuleSetFake implements StoreRuleSetInterface
{
    /**
     * @var list<array{0: string, 1: int}>
     */
    public array $asked = [];

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @param bool $unavailable whether reading the rules throws
     */
    public function __construct(private readonly array $rules = [], private readonly bool $unavailable = false)
    {
    }

    public function forStore(int $storeId): RuleSetInterface
    {
        $this->asked[] = ['forStore', $storeId];

        return (new RuleSetFactoryFake())->create($this->read($storeId));
    }

    public function rulesForStore(int $storeId): array
    {
        $this->asked[] = ['rulesForStore', $storeId];

        return $this->read($storeId);
    }

    /**
     * @param int $storeId
     * @return list<BlockingRuleDataInterface>
     */
    private function read(int $storeId): array
    {
        if ($this->unavailable) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
        }

        return $this->rules;
    }
}
