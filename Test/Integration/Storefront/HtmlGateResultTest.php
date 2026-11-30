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
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Html\HtmlGateInterface;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Rule\StoreRuleSet;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Interception\DefinitionInterface;
use Magento\Framework\Interception\PluginListInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\Result\Page;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The gate through the real container and interception, on results rendered by hand in the storefront area: it
 * runs after the head tag manager's injection and before the page cache stores the page, gates an HTML body, and
 * leaves a JSON body alone whatever it holds
 *
 * The module's cache type is switched on and emptied for each test and put back afterwards, emptied again; the
 * shared readers are reset, so no test sees another's rules.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class HtmlGateResultTest extends TestCase
{
    private const GATE = 'hryvinskyi_cookie_consent_html_gate';
    private const HEAD_INJECTION = 'hryvinskyi_head_tag_manager_result_injection';
    private const PAGE_CACHE = 'result-builtin-cache';
    private const TRACKER = '<script src="https://tracker.example/t.js" async></script>';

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
        $this->resetShared();
    }

    protected function tearDown(): void
    {
        $failure = null;
        foreach ([
            fn () => $this->policyChange()->flush(),
            fn () => $this->resetShared(),
            fn () => $this->cacheType->restore(),
        ] as $step) {
            try {
                $step();
            } catch (\Throwable $e) {
                $failure ??= $e;
            }
        }
        if ($failure !== null) {
            throw $failure;
        }
    }

    public function testTheGateRunsAfterTheHeadInjectionAndBeforeThePageCacheStoresThePage(): void
    {
        foreach ([Page::class, Raw::class, Json::class] as $result) {
            $after = $this->afterPlugins($result);
            $gate = array_search(self::GATE, $after, true);
            $head = array_search(self::HEAD_INJECTION, $after, true);
            $cache = array_search(self::PAGE_CACHE, $after, true);

            self::assertIsInt($gate, 'The gate is an after plugin of ' . $result);
            self::assertIsInt($head, 'The head injection is an after plugin of ' . $result);
            self::assertIsInt($cache, 'The page cache is an after plugin of ' . $result);
            self::assertLessThan($gate, $head, 'The head is injected before the gate reads the page.');
            self::assertLessThan($cache, $gate, 'The gate runs before the page cache stores the page.');
        }
    }

    /**
     * Other modules may contribute rules to every store, so the expected body is what the installation's gate makes
     * of the page over the installation's rule set for the store, whichever rules that holds.
     */
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAnHtmlBodyIsGatedWithOrWithoutAContentType(): void
    {
        $this->storeTrackerRule();
        $html = '<html><body>' . self::TRACKER . '<script src="https://cdn.example/lib.js"></script></body></html>';

        $named = $this->renderRaw($html, 'text/html; charset=UTF-8');
        $unnamed = $this->renderRaw($html, null);

        $expected = $this->get(HtmlGateInterface::class)->gate(
            $html,
            $this->get(StoreRuleSetInterface::class)->forStore($this->get(CurrentStoreInterface::class)->id())
        );
        self::assertStringNotContainsString(self::TRACKER, $expected, 'The stored rule holds the tracker back.');
        self::assertSame($expected, $named->getContent());
        self::assertSame($expected, $unnamed->getContent());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAJsonBodyHoldingAScriptTagIsLeftAsItIs(): void
    {
        $this->storeTrackerRule();
        $json = $this->results()->create(ResultFactory::TYPE_JSON);
        self::assertInstanceOf(Json::class, $json);
        $json->setData(['html' => self::TRACKER]);
        $response = $this->response();

        $json->renderResult($response);

        $body = $response->getContent();
        self::assertIsString($body);
        self::assertStringContainsString('<script src=', $body);
        self::assertSame(json_encode(['html' => self::TRACKER]), $body);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOffAnHtmlBodyIsLeftAsItIs(): void
    {
        $this->storeTrackerRule();

        self::assertSame(self::TRACKER, $this->renderRaw(self::TRACKER, 'text/html')->getContent());
    }

    /**
     * Render a raw result with the body and, when given, the content type
     *
     * @param string $body
     * @param string|null $contentType
     * @return HttpResponse
     */
    private function renderRaw(string $body, ?string $contentType): HttpResponse
    {
        $raw = $this->results()->create(ResultFactory::TYPE_RAW);
        self::assertInstanceOf(Raw::class, $raw);
        if ($contentType !== null) {
            $raw->setHeader('Content-Type', $contentType, true);
        }
        $raw->setContents($body);
        $response = $this->response();
        $raw->renderResult($response);

        return $response;
    }

    /**
     * The codes of the after plugins of a result's renderResult, in the order they run
     *
     * @param string $type
     * @return list<string>
     */
    private function afterPlugins(string $type): array
    {
        $pluginList = $this->objectManager->get(PluginListInterface::class);
        self::assertInstanceOf(PluginListInterface::class, $pluginList);
        $next = $pluginList->getNext($type, 'renderResult');
        self::assertNotSame([], $next, 'renderResult of ' . $type . ' has plugins.');
        self::assertArrayNotHasKey(
            DefinitionInterface::LISTENER_AROUND,
            $next,
            'No around plugin wraps renderResult, so the after plugins run in one sorted list.'
        );
        $listeners = $next[DefinitionInterface::LISTENER_AFTER] ?? [];
        self::assertIsArray($listeners);
        $after = [];
        foreach ($listeners as $code) {
            self::assertIsString($code);
            $after[] = $code;
        }

        return $after;
    }

    /**
     * A shared instance from the container, of the type asked for
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = $this->objectManager->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }

    private function results(): ResultFactory
    {
        $factory = $this->objectManager->get(ResultFactory::class);
        self::assertInstanceOf(ResultFactory::class, $factory);

        return $factory;
    }

    private function storeTrackerRule(): void
    {
        $factory = $this->objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $repository = $this->objectManager->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);
        $repository->save($factory->create(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads'));
        $this->policyChange()->flush();
        $this->resetShared();
    }

    private function response(): HttpResponse
    {
        $response = $this->objectManager->create(HttpResponse::class);
        self::assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    private function resetShared(): void
    {
        $rules = $this->objectManager->get(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSet::class, $rules);
        $rules->_resetState();
        $policy = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }
}
