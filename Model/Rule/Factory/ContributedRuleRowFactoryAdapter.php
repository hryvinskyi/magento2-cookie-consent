<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ContributedRuleRowFactoryInterface;

/**
 * Delegates to the generated factory of the contributed rule row contract
 */
class ContributedRuleRowFactoryAdapter implements ContributedRuleRowFactoryInterface
{
    /**
     * @param ContributedRuleRowInterfaceFactory $generated
     */
    public function __construct(private readonly ContributedRuleRowInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $sourceCode,
        RuleSourceDescriptionInterface $description,
        array $storeIds,
        bool $everyStoreView,
        ?TagManagementInterface $management = null
    ): ContributedRuleRowInterface {
        return $this->generated->create([
            'sourceCode' => $sourceCode,
            'description' => $description,
            'storeIds' => $storeIds,
            'everyStoreView' => $everyStoreView,
            'management' => $management,
        ]);
    }
}
