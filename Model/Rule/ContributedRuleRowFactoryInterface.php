<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;

/**
 * Creates a row of the contributed blocking rules
 */
interface ContributedRuleRowFactoryInterface
{
    /**
     * A row
     *
     * @param string $sourceCode
     * @param RuleSourceDescriptionInterface $description
     * @param list<int> $storeIds the store views the row applies to
     * @param bool $everyStoreView whether those are every storefront store view
     * @param TagManagementInterface|null $management the module that loads the row's tags; null when none does
     * @return ContributedRuleRowInterface
     */
    public function create(
        string $sourceCode,
        RuleSourceDescriptionInterface $description,
        array $storeIds,
        bool $everyStoreView,
        ?TagManagementInterface $management = null
    ): ContributedRuleRowInterface;
}
