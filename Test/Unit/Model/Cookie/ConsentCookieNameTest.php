<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Cookie;

use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieName;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Request\ConsentCookie;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The consent cookie's names: the configured one, its test variant and the marker; the one a request uses, in and
 * out of a test request; and the request reader reading the cookie of that name
 */
class ConsentCookieNameTest extends TestCase
{
    public function testTheDefaultNameIsThePublishedConstantAndTestModeAppendsItsEndings(): void
    {
        $names = $this->names(null);

        self::assertSame(VisitorConsentInterface::COOKIE_NAME, $names->configured());
        self::assertSame(VisitorConsentInterface::COOKIE_NAME . '_test', $names->testVariant());
        self::assertSame(VisitorConsentInterface::COOKIE_NAME . '_test_mode', $names->marker());
    }

    public function testAConfiguredNameIsReadTrimmedAndBothDerivedNamesFollowIt(): void
    {
        $names = $this->names('  shop_consent ');

        self::assertSame('shop_consent', $names->configured());
        self::assertSame('shop_consent_test', $names->testVariant());
        self::assertSame('shop_consent_test_mode', $names->marker());
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function unusable(): array
    {
        return [
            'empty' => [''],
            'a space' => ['shop consent'],
            'a semicolon' => ['shop;consent'],
            'too long' => [str_repeat('a', 65)],
            'the test ending' => ['shop_test'],
            'the marker ending' => ['shop_test_mode'],
            'not text' => [['shop']],
        ];
    }

    #[DataProvider('unusable')]
    public function testAStoredNameTheGrammarRefusesReadsAsTheDefault(mixed $stored): void
    {
        self::assertSame(VisitorConsentInterface::COOKIE_NAME, $this->names($stored)->configured());
    }

    public function testOutsideATestRequestTheConfiguredNameIsUsed(): void
    {
        $name = new ConsentCookieName($this->names('shop_consent'), new ConsentActivityFake(testMode: true));

        self::assertSame('shop_consent', $name->name());
    }

    public function testInATestRequestTheTestVariantIsUsed(): void
    {
        $name = new ConsentCookieName(
            $this->names('shop_consent'),
            new ConsentActivityFake(testMode: true, testRequest: true)
        );

        self::assertSame('shop_consent_test', $name->name());
    }

    public function testTheRequestReaderReadsTheCookieOfTheRequestsName(): void
    {
        $cookies = $this->createStub(CookieReaderInterface::class);
        $cookies->method('getCookie')->willReturnMap([
            ['shop_consent', null, 'real'],
            ['shop_consent_test', null, 'tested'],
        ]);
        $names = $this->names('shop_consent');

        $ordinary = new ConsentCookie($cookies, new ConsentCookieName($names, new ConsentActivityFake()));
        $tester = new ConsentCookie(
            $cookies,
            new ConsentCookieName($names, new ConsentActivityFake(testMode: true, testRequest: true))
        );

        self::assertSame('real', $ordinary->value());
        self::assertSame('tested', $tester->value());
    }

    private function names(mixed $stored): ConsentCookieNames
    {
        $values = $stored === null ? [] : [ConsentCookieNames::XML_PATH_COOKIE_NAME => $stored];

        return new ConsentCookieNames(new ScopeConfigFake($values), new CookieNameGrammar());
    }
}
