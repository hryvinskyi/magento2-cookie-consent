<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettingsInterface;

/**
 * The `strict` mode's rule for an undeclared cookie: it is treated as the category the setting names, and written
 * exactly when the visitor's consent allows that category
 *
 * Without a setting, or with one naming a category the store's policy does not hold as an active one, that is the
 * policy's last category in display order. Both readers are cached for the request and between requests, so the
 * rule costs no query on a warm cache.
 */
class TreatUnknownAsCategory implements UnknownCookieRuleInterface
{
    /**
     * @param GuardSettingsInterface $settings
     * @param StorefrontPolicyInterface $policies
     * @param VisitorConsentInterface $consent
     */
    public function __construct(
        private readonly GuardSettingsInterface $settings,
        private readonly StorefrontPolicyInterface $policies,
        private readonly VisitorConsentInterface $consent
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    public function allows(int $storeId): bool
    {
        $category = $this->settings->getUnknownCategory($storeId, $this->policies->forStore($storeId));

        return $this->consent->current()->allows($category);
    }
}
