<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads the consent cookie name from the default scope, the only scope the settings form offers it in
 *
 * A value can reach the configuration without passing the settings form (a deployment file, the command line), so
 * the name is checked again on every read: one the grammar refuses reads as the documented default, so the server
 * never writes or reads a cookie the storefront script would refuse to.
 */
class ConsentCookieNames implements ConsentCookieNamesInterface
{
    public const XML_PATH_COOKIE_NAME = 'hryvinskyi_cookie_consent/consent/cookie_name';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param CookieNameGrammar $grammar
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly CookieNameGrammar $grammar
    ) {
    }

    /**
     * @inheritDoc
     */
    public function configured(): string
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_COOKIE_NAME);
        $name = is_string($value) ? trim($value) : '';

        return $this->grammar->isUsable($name) ? $name : VisitorConsentInterface::COOKIE_NAME;
    }

    /**
     * @inheritDoc
     */
    public function testVariant(): string
    {
        return $this->configured() . CookieNameGrammar::TEST_SUFFIX;
    }

    /**
     * @inheritDoc
     */
    public function marker(): string
    {
        return $this->configured() . CookieNameGrammar::MARKER_SUFFIX;
    }
}
