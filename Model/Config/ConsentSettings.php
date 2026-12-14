<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\GrantedBeforeDecisionSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the consent settings of a store view from the configuration, defending against values no form checked
 */
class ConsentSettings implements ConsentSettingsInterface, GrantedBeforeDecisionSettingsInterface
{
    public const XML_PATH_ENABLED = 'hryvinskyi_cookie_consent/general/enabled';
    public const XML_PATH_MODEL = 'hryvinskyi_cookie_consent/consent/model';
    public const XML_PATH_GRANTED_BEFORE_DECISION = 'hryvinskyi_cookie_consent/consent/granted_before_decision';
    public const XML_PATH_LIFETIME_DAYS = 'hryvinskyi_cookie_consent/consent/lifetime_days';
    public const XML_PATH_PRIVACY_SIGNAL = 'hryvinskyi_cookie_consent/consent/privacy_signal';
    public const XML_PATH_RELOAD_ON_WITHDRAW = 'hryvinskyi_cookie_consent/consent/reload_on_withdraw';

    private const SECONDS_PER_DAY = 86400;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param LifetimeRange $lifetimeRange
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly LifetimeRange $lifetimeRange
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->flag(self::XML_PATH_ENABLED, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getModel(int $storeId): ConsentModel
    {
        $value = $this->value(self::XML_PATH_MODEL, $storeId);

        return (is_string($value) ? ConsentModel::tryFrom(trim($value)) : null) ?? ConsentModel::OptIn;
    }

    /**
     * @inheritDoc
     */
    public function getGrantedBeforeDecision(int $storeId): array
    {
        $value = $this->value(self::XML_PATH_GRANTED_BEFORE_DECISION, $storeId);
        if (!is_string($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $code): bool => $code !== ''
        )));
    }

    /**
     * @inheritDoc
     */
    public function getLifetime(int $storeId): int
    {
        $days = $this->lifetimeRange->days($this->value(self::XML_PATH_LIFETIME_DAYS, $storeId))
            ?? LifetimeRange::DEFAULT_DAYS;

        return $days * self::SECONDS_PER_DAY;
    }

    /**
     * @inheritDoc
     */
    public function appliesPrivacySignal(int $storeId): bool
    {
        return $this->flag(self::XML_PATH_PRIVACY_SIGNAL, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function reloadsOnWithdraw(int $storeId): bool
    {
        return $this->flag(self::XML_PATH_RELOAD_ON_WITHDRAW, $storeId);
    }

    /**
     * A yes/no setting of the store view
     *
     * @param string $path
     * @param int $storeId
     * @return bool
     */
    private function flag(string $path, int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * The raw value of a setting of the store view
     *
     * @param string $path
     * @param int $storeId
     * @return mixed
     */
    private function value(string $path, int $storeId): mixed
    {
        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
