<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * Holds back the scripts of a host that wrote an observed name, through the merchant's blocking rules
 */
interface HostHoldBackInterface
{
    /**
     * The stored rule that already holds the host back; null for none
     *
     * A script rule whose patterns include the host itself, active or not (saving another would be refused as
     * taken), else the active script rule that wins for an address on the host, as the storefront would resolve it.
     * A host no address pattern can name has none.
     *
     * @param string $host lower-case
     * @return BlockingRuleInterface|null
     */
    public function holderOf(string $host): ?BlockingRuleInterface;

    /**
     * Create and save an active script rule for the host, waiting for the category, of origin "observed"
     *
     * Named by the provider, or by the host when there is no provider. Saved through the blocking rule repository,
     * so every blocking rule rule applies; call it inside the declaration's transaction.
     *
     * @param string $host lower-case
     * @param string $categoryCode
     * @param string $provider may be empty
     * @return BlockingRuleInterface the rule as stored
     * @throws BlockingRuleException
     * @throws CouldNotSaveException
     */
    public function holdBack(string $host, string $categoryCode, string $provider): BlockingRuleInterface;
}
