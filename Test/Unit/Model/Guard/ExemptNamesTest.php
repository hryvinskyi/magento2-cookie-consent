<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard;

use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Guard\ExemptNames;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * The guard never refuses the session's own cookie, whatever the setting names it, nor the three consent cookies
 * of the configured name: the consent cookie, its test variant and the test marker
 */
class ExemptNamesTest extends TestCase
{
    public function testTheSessionNameIsAskedOfTheSessionConfigurationAndTheConsentCookiesAreExempt(): void
    {
        $names = $this->names('shop_session');

        self::assertTrue($names->covers('shop_session'));
        self::assertTrue($names->covers(VisitorConsentInterface::COOKIE_NAME));
        self::assertTrue($names->covers(VisitorConsentInterface::COOKIE_NAME . '_test'));
        self::assertTrue($names->covers(VisitorConsentInterface::COOKIE_NAME . '_test_mode'));
        self::assertFalse($names->covers('PHPSESSID'), 'The default name is not assumed when another is set.');
        self::assertFalse($names->covers('form_key'));
        self::assertFalse($names->covers(''));
        self::assertFalse($names->covers('hryvinskyi_cookie_consent_observed'), 'a storage key is no cookie');
    }

    public function testAnEmptySessionNameExemptsNothingButTheConsentCookies(): void
    {
        $names = $this->names('');

        self::assertFalse($names->covers('x'));
        self::assertTrue($names->covers(VisitorConsentInterface::COOKIE_NAME));
    }

    public function testARenamedConsentCookieIsExemptUnderItsNewNamesAndNoLongerUnderTheDefault(): void
    {
        $names = $this->names('shop_session', 'shop_consent');

        self::assertTrue($names->covers('shop_consent'));
        self::assertTrue($names->covers('shop_consent_test'));
        self::assertTrue($names->covers('shop_consent_test_mode'));
        self::assertFalse($names->covers(VisitorConsentInterface::COOKIE_NAME));
        self::assertFalse($names->covers(VisitorConsentInterface::COOKIE_NAME . '_test'));
    }

    private function names(string $sessionName, ?string $cookieName = null): ExemptNames
    {
        $session = $this->createStub(SessionConfigInterface::class);
        $session->method('getName')->willReturn($sessionName);
        $values = $cookieName === null ? [] : [ConsentCookieNames::XML_PATH_COOKIE_NAME => $cookieName];

        return new ExemptNames(
            $session,
            new OwnStorageNames(new ConsentCookieNames(new ScopeConfigFake($values), new CookieNameGrammar()))
        );
    }
}
