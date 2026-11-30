<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Policy;

use Hryvinskyi\CookieConsent\Api\ConsentCookieCodecInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Request\GlobalPrivacyControlHeader;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Laminas\Http\Headers;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The visitor's consent through the real container: the request's consent cookie, its privacy signal header and
 * the store's settings
 *
 * A test sets the cookie in the request's cookies and removes it afterwards; the header goes on a request of its
 * own, so the shared request is never changed.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class VisitorConsentTest extends TestCase
{
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const EVERY_CODE = ['necessary', 'preferences', 'statistics', 'marketing'];

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
    }

    protected function tearDown(): void
    {
        unset($_COOKIE[VisitorConsentInterface::COOKIE_NAME]);
        $policies = $this->objectManager->get(StorefrontPolicyInterface::class);
        if ($policies instanceof StorefrontPolicy) {
            $policies->_resetState();
        }
        $this->cacheType->restore();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAConsentCookieIsADecidedConsentWithItsCodes(): void
    {
        $decidedAt = time() - 60;
        $_COOKIE[VisitorConsentInterface::COOKIE_NAME] = $this->cookie($decidedAt, ['necessary', 'statistics']);

        $consent = $this->consent(false);

        self::assertTrue($consent->isDecided());
        self::assertSame(['necessary', 'statistics'], $consent->getAllowedCodes());
        self::assertSame(self::ID, $consent->getId());
        self::assertSame(DecisionMethod::Custom, $consent->getMethod());
        self::assertSame($decidedAt, $consent->getDecidedAt());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(ConsentSettings::XML_PATH_MODEL, 'opt_out', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePrivacySignalOnAnUndecidedRequestAllowsTheEssentialCodeOnly(): void
    {
        $without = $this->consent(false);
        $with = $this->consent(true);

        self::assertFalse($without->isDecided());
        self::assertSame(self::EVERY_CODE, $without->getAllowedCodes());
        self::assertFalse($with->isDecided());
        self::assertSame(['necessary'], $with->getAllowedCodes());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOffEverythingIsAllowedWhateverTheCookieSays(): void
    {
        $_COOKIE[VisitorConsentInterface::COOKIE_NAME] = $this->cookie(time() - 60, ['necessary']);

        $consent = $this->consent(true);

        self::assertFalse($consent->isDecided());
        self::assertSame(self::EVERY_CODE, $consent->getAllowedCodes());
    }

    /**
     * The consent a fresh reader judges, on a request that carries the privacy signal header or not
     */
    private function consent(bool $privacySignal): ConsentInterface
    {
        $request = $this->objectManager->create(HttpRequest::class);
        self::assertInstanceOf(HttpRequest::class, $request);
        if ($privacySignal) {
            $headers = $request->getHeaders();
            self::assertInstanceOf(Headers::class, $headers);
            $headers->addHeaderLine('Sec-GPC', '1');
        }

        $visitor = $this->objectManager->create(
            VisitorConsentInterface::class,
            [
                'privacySignal' => $this->objectManager->create(
                    GlobalPrivacyControlHeader::class,
                    ['request' => $request]
                ),
            ]
        );
        self::assertInstanceOf(VisitorConsentInterface::class, $visitor);

        return $visitor->current();
    }

    /**
     * @param list<string> $codes
     */
    private function cookie(int $decidedAt, array $codes): string
    {
        $states = $this->objectManager->get(ConsentStateFactoryInterface::class);
        self::assertInstanceOf(ConsentStateFactoryInterface::class, $states);
        $codec = $this->objectManager->get(ConsentCookieCodecInterface::class);
        self::assertInstanceOf(ConsentCookieCodecInterface::class, $codec);
        $revision = $this->objectManager->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $codec->encode(
            $states->decided(self::ID, $revision->current(), $decidedAt, DecisionMethod::Custom, $codes)
        );
    }
}
