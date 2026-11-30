<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Rule\StoreRuleSet;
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
 * A storefront page through real dispatch carries the rule hit reporter while the store has one of the merchant's
 * stored rules in force and some sessions report: its slice in the settings document — the observation sample and
 * the store's rule hits address — and its file in the inline runtime
 *
 * The module's cache type and the full-page cache are switched on and emptied for each test and put back as they
 * were, emptied again; the rule sets, the policy, the runtime script and the head manager are reset before and after.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class RuleHitsPartPageTest extends AbstractController
{
    private const STORE = 'default';
    private const PART = "parts['rule-hits']";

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
        $this->resetShared();
        $this->headTagManager()->clear();
    }

    protected function tearDown(): void
    {
        $this->policyChange()->flush();
        $this->headTagManager()->clear();
        $this->resetShared();
        $this->pageCache->restore();
        $this->consentCache->restore();
        parent::tearDown();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.25')]
    public function testWithAStoredRuleThePageCarriesTheReporterAndItsSlice(): void
    {
        $this->storeRule();

        $this->dispatch('/');

        $head = $this->head();
        $parts = $this->settingsOf($head)['parts'] ?? null;
        self::assertIsArray($parts);
        $hits = $parts['rule-hits'] ?? null;
        self::assertIsArray($hits);
        self::assertSame(['sample', 'endpoint'], array_keys($hits));
        self::assertSame(0.25, $hits['sample']);
        self::assertIsString($hits['endpoint']);
        self::assertStringEndsWith('/rest/' . self::STORE . '/V1/cookie-consent/rule-hits', $hits['endpoint']);
        self::assertStringContainsString(self::PART, $head);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(DeliverySettings::XML_PATH_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0')]
    public function testWithAStoredRuleAndNoSessionReportingThePageCarriesNoReporter(): void
    {
        $this->storeRule();

        $this->dispatch('/');

        $head = $this->head();
        $parts = $this->settingsOf($head)['parts'] ?? [];
        self::assertIsArray($parts);
        self::assertArrayNotHasKey('rule-hits', $parts);
        self::assertStringNotContainsString(self::PART, $head);
    }

    /**
     * Store an active rule of the merchant's and announce the change, so the store's rule set is read anew
     *
     * @return void
     */
    private function storeRule(): void
    {
        $factory = $this->_objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $repository = $this->_objectManager->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);
        $repository->save($factory->create(RuleTarget::ScriptSrc, 'cdn.example.net/pixel/', 'marketing', 'Pixel'));
        $this->policyChange()->flush();
        $this->resetShared();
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

    private function resetShared(): void
    {
        $rules = $this->_objectManager->get(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSet::class, $rules);
        $rules->_resetState();
        $policy = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
        $assembler = $this->_objectManager->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);
        $assembler->_resetState();
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->_objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function headTagManager(): HeadTagManagerInterface
    {
        $manager = $this->_objectManager->get(HeadTagManagerInterface::class);
        self::assertInstanceOf(HeadTagManagerInterface::class, $manager);

        return $manager;
    }
}
