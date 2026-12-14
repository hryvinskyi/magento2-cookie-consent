<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Policy;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\GrantedBeforeDecisionSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\PolicyFactoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreCategoriesInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;

/**
 * Builds the policy from the settings, the revision and the store's categories
 *
 * A store that is not a storefront store, wording that cannot be read in the store's environment, and stored
 * categories that make no valid policy (no essential category left, a code outside the grammar) each surface as a
 * policy that is unavailable, with the cause attached.
 */
class PolicyBuilder implements PolicyBuilderInterface
{
    /**
     * @param StorefrontStoresInterface $stores
     * @param ConsentSettingsInterface $settings
     * @param PolicyRevisionInterface $revision
     * @param StoreCategoriesInterface $categories
     * @param PolicyFactoryInterface $policies
     * @param GrantedBeforeDecisionSettingsInterface $grantedBeforeDecision
     */
    public function __construct(
        private readonly StorefrontStoresInterface $stores,
        private readonly ConsentSettingsInterface $settings,
        private readonly PolicyRevisionInterface $revision,
        private readonly StoreCategoriesInterface $categories,
        private readonly PolicyFactoryInterface $policies,
        private readonly GrantedBeforeDecisionSettingsInterface $grantedBeforeDecision
    ) {
    }

    /**
     * @inheritDoc
     */
    public function build(int $storeId): PolicyInterface
    {
        if (!$this->stores->has($storeId)) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::UnknownStore, $storeId);
        }

        try {
            return $this->policies->create(
                $this->settings->getModel($storeId),
                $this->revision->current(),
                $this->settings->getLifetime($storeId),
                $this->categories->forStore($storeId),
                '',
                $this->grantedBeforeDecision->getGrantedBeforeDecision($storeId)
            );
        } catch (StoreEnvironmentException $e) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::StoreEnvironment, $storeId, $e);
        } catch (InvalidPolicyException $e) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId, $e);
        }
    }
}
