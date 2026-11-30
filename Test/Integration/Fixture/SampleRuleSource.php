<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * A contributed rule source `sample` that follows two settings, as a module's own source follows its settings
 *
 * While its switch setting is on it holds back `tags.example.net/sample.js` until the category its category setting
 * names (Marketing when that holds none); while it is off it contributes nothing. The settings are existing yes/no
 * and category settings of the consent configuration, so a test can save them through the wizard.
 */
class SampleRuleSource implements BlockingRuleSourceInterface
{
    public const CODE = 'sample';
    public const ADDRESS = 'tags.example.net/sample.js';
    public const HOST = 'tags.example.net';
    public const SWITCH_PATH = 'hryvinskyi_cookie_consent/gate/script_guard';
    public const CATEGORY_PATH = 'hryvinskyi_cookie_consent/guard/unknown_category';
    public const ENABLED_PATH = 'hryvinskyi_cookie_consent/gate/enabled';
    public const USED_PATH = 'hryvinskyi_cookie_consent/general/enabled';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param RulePatternFactoryInterface $patterns
     * @param BlockingRuleDataFactoryInterface $ruleData
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly RulePatternFactoryInterface $patterns,
        private readonly BlockingRuleDataFactoryInterface $ruleData
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function rules(int $storeId): array
    {
        if (!$this->scopeConfig->isSetFlag(self::SWITCH_PATH, ScopeInterface::SCOPE_STORE, $storeId)) {
            return [];
        }
        $category = $this->scopeConfig->getValue(self::CATEGORY_PATH, ScopeInterface::SCOPE_STORE, $storeId);

        return [
            $this->ruleData->create(
                $this->patterns->create(RuleTarget::ScriptSrc, self::ADDRESS),
                is_string($category) && $category !== '' ? $category : 'marketing',
                'Sample tags'
            ),
        ];
    }
}
