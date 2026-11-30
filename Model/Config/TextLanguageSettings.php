<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the text-language settings of a store view from the configuration
 */
class TextLanguageSettings implements TextLanguageSettingsInterface
{
    public const XML_PATH_KEEP_DEFAULT_TEXTS = 'hryvinskyi_cookie_consent/texts/keep_default_texts';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function keepsDefaultTexts(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_KEEP_DEFAULT_TEXTS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
