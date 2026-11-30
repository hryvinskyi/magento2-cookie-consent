<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ContributedRuleRow;
use Hryvinskyi\CookieConsent\Model\Rule\ContributedRuleRowFactoryInterface;

/**
 * Builds the real contributed rule row, as the container's factory would
 */
class ContributedRuleRowFactoryFake implements ContributedRuleRowFactoryInterface
{
    public function create(
        string $sourceCode,
        RuleSourceDescriptionInterface $description,
        array $storeIds,
        bool $everyStoreView,
        ?TagManagementInterface $management = null
    ): ContributedRuleRowInterface {
        return new ContributedRuleRow($sourceCode, $description, $storeIds, $everyStoreView, $management);
    }
}
