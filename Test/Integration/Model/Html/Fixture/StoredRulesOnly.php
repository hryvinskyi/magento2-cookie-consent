<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Html\Fixture;

use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\StoredRuleSource;
use Magento\Framework\ObjectManagerInterface;

/**
 * A store's rule set read from the merchant's stored rules alone
 *
 * Any installed module may contribute rules to every store, so a test that needs a store with a given set of rules
 * builds its reader over the stored source only. The reader is built by the container with its real collaborators;
 * only its collector's `sources` and its cache are given here, per instance, so the container's configuration is
 * never changed and nothing has to be undone.
 */
class StoredRulesOnly
{
    /**
     * @param ObjectManagerInterface $objectManager
     */
    public function __construct(private readonly ObjectManagerInterface $objectManager)
    {
    }

    /**
     * A fresh reader of the stored rules, caching nothing
     *
     * @return StoreRuleSetInterface
     */
    public function reader(): StoreRuleSetInterface
    {
        $collector = $this->objectManager->create(RuleCollector::class, [
            'sources' => ['stored' => $this->objectManager->get(StoredRuleSource::class)],
        ]);
        $reader = $this->objectManager->create(StoreRuleSetInterface::class, [
            'collector' => $collector,
            'cache' => $this->objectManager->create(UncachedConsentCache::class),
        ]);
        if (!$reader instanceof StoreRuleSetInterface) {
            throw new \LogicException('The container does not build a store rule set.');
        }

        return $reader;
    }
}
