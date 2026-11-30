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
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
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
 * A storefront page through real dispatch carries the stored rules' ids in the script guard's slice, the rules the
 * `rule` library builds its rule set from, so the browser can say which rule held something back: each stored rule
 * with its id as a number, and the library itself with no slice
 *
 * The module's cache type and the full-page cache are switched on and emptied for each test and put back as they
 * were, emptied again; the runtime script and the head manager are reset before and after. The stored rule goes with
 * the isolating transaction.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class RuleIdsSlicePageTest extends AbstractController
{
    private const STORE = 'default';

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
    public function testAStoredRuleReachesThePageWithItsIdAsANumber(): void
    {
        $rules = $this->_objectManager->get(BlockingRuleRepositoryInterface::class);
        $factory = $this->_objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $rules);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $ruleId = $rules->save(
            $factory->create(RuleTarget::ScriptSrc, 'cdn.rule-ids-page.test.example', 'marketing', 'Ads')
        )->getId();
        self::assertNotNull($ruleId);
        $change = $this->_objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->announce();
        $change->flush();

        $this->dispatch('/');

        $head = $this->head();
        $parts = $this->settingsOf($head)['parts'] ?? null;
        self::assertIsArray($parts);
        self::assertArrayNotHasKey('rule', $parts, 'The library prints no slice of its own.');
        $guard = $parts['guard-script'] ?? null;
        self::assertIsArray($guard);
        $guarded = $guard['rules'] ?? null;
        self::assertIsArray($guarded);
        self::assertContains(
            [
                'target' => 'script_src',
                'pattern' => 'cdn.rule-ids-page.test.example',
                'category' => 'marketing',
                'label' => 'Ads',
                'id' => $ruleId,
            ],
            $guarded
        );
        self::assertStringContainsString('"id":' . $ruleId . '}', $head, 'The id is printed as a JSON number.');
        self::assertStringContainsString("parts['rule']", $head);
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
