<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\DeliverySettings;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture\PageCacheSwitch;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A storefront page through real dispatch carries the visit reporter only while visits are counted: its slice in the
 * settings document — the observation sample and the store's visits address — and its file in the inline runtime
 *
 * The module's cache type and the full-page cache are switched on and emptied for each test and put back as they
 * were, emptied again; the runtime script and the head manager are reset before and after.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class VisitsPartPageTest extends AbstractController
{
    private const STORE = 'default';
    private const PART = "parts['visits']";

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $consentCache;

    /**
     * @var PageCacheSwitch
     */
    private PageCacheSwitch $pageCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->pageCache = new PageCacheSwitch();
        $this->assembler()->_resetState();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $this->headTagManager()->clear();
        $this->assembler()->_resetState();
        $this->pageCache->restore();
        $this->consentCache->restore();
        parent::tearDown();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.25')]
    public function testWithCountingOnThePageCarriesTheVisitReporterAndItsSlice(): void
    {
        $this->dispatch('/');

        $head = $this->head();
        $parts = $this->settingsOf($head)['parts'] ?? null;
        self::assertIsArray($parts);
        $visits = $parts['visits'] ?? null;
        self::assertIsArray($visits);
        self::assertSame(['sample', 'endpoint'], array_keys($visits));
        self::assertSame(0.25, $visits['sample']);
        self::assertIsString($visits['endpoint']);
        self::assertStringEndsWith('/rest/' . self::STORE . '/V1/cookie-consent/visits', $visits['endpoint']);
        self::assertStringContainsString(self::PART, $head);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '0')]
    public function testWithCountingOffThePageCarriesNoVisitReporter(): void
    {
        $this->dispatch('/');

        $head = $this->head();
        $parts = $this->settingsOf($head)['parts'] ?? [];
        self::assertIsArray($parts);
        self::assertArrayNotHasKey('visits', $parts);
        self::assertStringNotContainsString(self::PART, $head);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0')]
    public function testWithCountingOnAndNoSessionReportingThePageCarriesNoVisitReporter(): void
    {
        $this->dispatch('/');

        $head = $this->head();
        $parts = $this->settingsOf($head)['parts'] ?? [];
        self::assertIsArray($parts);
        self::assertArrayNotHasKey('visits', $parts);
        self::assertStringNotContainsString(self::PART, $head);
    }

    /**
     * The settings document a head prints, decoded
     *
     * @param string $head
     * @return array<mixed>
     */
    private function settingsOf(string $head): array
    {
        if (preg_match('#<script[^>]* id="hryvinskyi-cookie-consent-config"[^>]*>(.*?)</script>#s', $head, $match)
            !== 1
        ) {
            self::fail('The settings document is printed.');
        }
        $settings = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($settings);

        return $settings;
    }

    /**
     * The head of the page
     *
     * @return string
     */
    private function head(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        if (preg_match('#<head[^>]*>(.*)</head>#s', (string) $response->getBody(), $match) !== 1) {
            self::fail('The page has no head.');
        }

        return $match[1];
    }

    private function assembler(): RuntimeAssembler
    {
        $assembler = $this->_objectManager->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);

        return $assembler;
    }

    private function headTagManager(): HeadTagManagerInterface
    {
        $manager = $this->_objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $manager);

        return $manager;
    }
}
