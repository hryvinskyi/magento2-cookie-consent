<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads the advising run's and automatic declaration's settings from the default scope, defending against values no
 * form checked
 */
class SuggestionSettings implements SuggestionSettingsInterface
{
    public const XML_PATH_RUN_LIMIT = 'hryvinskyi_cookie_consent/suggestions/run_limit';
    public const XML_PATH_RUN_SECONDS = 'hryvinskyi_cookie_consent/suggestions/run_seconds';
    public const XML_PATH_AUTO_DECLARE = 'hryvinskyi_cookie_consent/suggestions/auto_declare';
    public const XML_PATH_THRESHOLD = 'hryvinskyi_cookie_consent/suggestions/threshold';
    public const XML_PATH_MIN_DAYS = 'hryvinskyi_cookie_consent/suggestions/min_days';
    public const XML_PATH_RUN_CAP = 'hryvinskyi_cookie_consent/suggestions/run_cap';
    public const XML_PATH_DAY_CAP = 'hryvinskyi_cookie_consent/suggestions/day_cap';

    /**
     * The stored values that switch automatic declaration on; anything else leaves it off
     */
    private const SWITCHED_ON = ['1', 1, true];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param SuggestionSettingsRange $range
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly SuggestionSettingsRange $range
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getRunLimit(): int
    {
        return $this->wholeNumber(SuggestionSettingsRange::RUN_LIMIT, self::XML_PATH_RUN_LIMIT);
    }

    /**
     * @inheritDoc
     */
    public function getRunSeconds(): int
    {
        return $this->wholeNumber(SuggestionSettingsRange::RUN_SECONDS, self::XML_PATH_RUN_SECONDS);
    }

    /**
     * @inheritDoc
     */
    public function isAutoDeclare(): bool
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_AUTO_DECLARE);

        return in_array(is_string($value) ? trim($value) : $value, self::SWITCHED_ON, true);
    }

    /**
     * @inheritDoc
     */
    public function getThreshold(): float
    {
        return $this->range->threshold($this->scopeConfig->getValue(self::XML_PATH_THRESHOLD))
            ?? SuggestionSettingsRange::THRESHOLD_DEFAULT;
    }

    /**
     * @inheritDoc
     */
    public function getMinDays(): int
    {
        return $this->wholeNumber(SuggestionSettingsRange::MIN_DAYS, self::XML_PATH_MIN_DAYS);
    }

    /**
     * @inheritDoc
     */
    public function getRunCap(): int
    {
        return $this->wholeNumber(SuggestionSettingsRange::RUN_CAP, self::XML_PATH_RUN_CAP);
    }

    /**
     * @inheritDoc
     */
    public function getDayCap(): int
    {
        return $this->wholeNumber(SuggestionSettingsRange::DAY_CAP, self::XML_PATH_DAY_CAP);
    }

    /**
     * A whole-number setting as stored, or its default when what is stored lies outside its bounds
     *
     * @param string $setting
     * @param string $path
     * @return int
     */
    private function wholeNumber(string $setting, string $path): int
    {
        return $this->range->value($setting, $this->scopeConfig->getValue($path)) ?? $this->range->default($setting);
    }
}
