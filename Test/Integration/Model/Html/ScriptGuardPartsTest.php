<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Html;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\GateSettings;
use Hryvinskyi\CookieConsent\Model\Gate\StoreBasePathInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAssembler;
use Hryvinskyi\CookieConsent\Model\Runtime\ScriptGuardPart;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Html\Fixture\StoredRulesOnly;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The script guard and its `rule` library through the real parts pool, rule set and assembler: both are printed
 * when the store holds scripts back, the guard's setting is on and the store has a rule for a script or frame
 * address; the guard's slice lists those rules, each stored rule with its id, and the store's never-block pages
 * joined to its base path, and the library prints no slice
 *
 * The module's cache type is switched on and emptied for each test and put back afterwards, emptied again.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class ScriptGuardPartsTest extends TestCase
{
    /** Two never-block lines, as the store's settings hold them */
    private const SKIP_LINES = "/checkout\n/customer/account/";

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->forget();
    }

    protected function tearDown(): void
    {
        $this->forget();
        $this->cacheType->restore();
    }

    public function testThePoolHoldsTheLibraryBeforeTheGuard(): void
    {
        $parts = $this->get(PartPoolInterface::class)->parts();
        $codes = array_keys($parts);
        $rule = array_search('rule', $codes, true);
        $guard = array_search('guard-script', $codes, true);

        self::assertIsInt($rule);
        self::assertIsInt($guard);
        self::assertLessThan($guard, $rule);
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/rule.js', $parts['rule']->getFileId());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/guard-script.js', $parts['guard-script']->getFileId());
    }

    public function testWithAnAddressRuleTheGuardAndItsLibraryArePrintedWithTheGuardsSlice(): void
    {
        $scriptId = $this->store(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads');
        $this->store(RuleTarget::ScriptInline, 'fixtureQueue.push(', 'statistics', '');
        $embedId = $this->store(RuleTarget::EmbedSrc, 'www.video.example/embed/', 'marketing', 'Video player');
        $this->forget();
        $storeId = $this->defaultStoreId();

        $script = $this->assembler()->forStore($storeId);
        $parts = $this->parts($storeId);

        self::assertStringContainsString("parts['rule']=", $script);
        self::assertStringContainsString("parts['guard-script']=", $script);
        self::assertArrayNotHasKey('rule', $parts, 'The library prints no slice.');
        $slice = $parts['guard-script'] ?? null;
        self::assertIsArray($slice);
        self::assertSame([], $slice['skip'] ?? null, 'The store lists no never-block page.');
        $guard = $slice['rules'] ?? null;
        self::assertIsArray($guard);
        self::assertContains(
            [
                'target' => 'script_src',
                'pattern' => 'tracker.example',
                'category' => 'marketing',
                'label' => 'Ads',
                'id' => $scriptId,
            ],
            $guard,
            'A stored rule carries its id, so the browser can say which rule held something back.'
        );
        self::assertContains(
            [
                'target' => 'embed_src',
                'pattern' => 'www.video.example/embed/',
                'category' => 'marketing',
                'label' => 'Video player',
                'id' => $embedId,
            ],
            $guard
        );
        foreach ($guard as $rule) {
            self::assertIsArray($rule);
            self::assertNotSame('script_inline', $rule['target'] ?? null, 'Inline-text rules are not sent.');
        }
    }

    /**
     * Built over the stored rules alone: other modules may contribute address rules to every store, so the store's
     * whole rule set cannot be made to hold inline-text rules only. The guard, its library and the wrapped guard are
     * the classes and virtual types the pool holds, built by the container; only the rule set they read is given.
     */
    public function testWithInlineTextRulesOnlyNeitherTheGuardNorItsLibraryIsOnThePage(): void
    {
        $this->store(RuleTarget::ScriptInline, 'fixtureQueue.push(', 'statistics', '');
        $this->forget();
        $storeId = $this->defaultStoreId();
        $rules = (new StoredRulesOnly(Bootstrap::getObjectManager()))->reader();
        self::assertNotSame([], $rules->rulesForStore($storeId), 'The stored inline-text rule is read.');

        [$guard, $library, $wrapped] = $this->scriptGuardOver($rules);

        self::assertFalse($guard->isActive($storeId));
        self::assertSame(['rules' => [], 'skip' => []], $guard->config($storeId));
        self::assertFalse($library->isActive($storeId));
        self::assertFalse($wrapped->isActive($storeId));

        $ruleId = $this->store(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads');
        [$guard, $library, $wrapped] = $this->scriptGuardOver((new StoredRulesOnly(Bootstrap::getObjectManager()))
            ->reader());

        self::assertTrue($wrapped->isActive($storeId), 'With an address rule stored, the same parts are on.');
        self::assertTrue($library->isActive($storeId));
        self::assertSame(
            [[
                'target' => 'script_src',
                'pattern' => 'tracker.example',
                'category' => 'marketing',
                'label' => 'Ads',
                'id' => $ruleId,
            ]],
            $guard->config($storeId)['rules']
        );
    }

    #[Config(GateSettings::XML_PATH_SKIP_PATHS, self::SKIP_LINES, ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheGuardsSliceListsTheNeverBlockPagesJoinedToTheStoresBasePath(): void
    {
        $this->store(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads');
        $this->forget();
        $storeId = $this->defaultStoreId();
        $base = rtrim($this->get(StoreBasePathInterface::class)->forStore($storeId), '/');

        $slice = $this->parts($storeId)['guard-script'] ?? null;

        self::assertIsArray($slice);
        self::assertSame([$base . '/checkout', $base . '/customer/account/'], $slice['skip'] ?? null);
    }

    #[Config(GateSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithHoldingBackOffNeitherIsPrinted(): void
    {
        $this->store(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads');
        $this->forget();
        $storeId = $this->defaultStoreId();

        $script = $this->assembler()->forStore($storeId);

        self::assertStringNotContainsString("parts['guard-script']=", $script);
        self::assertStringNotContainsString("parts['rule']=", $script);
        self::assertArrayNotHasKey('guard-script', $this->parts($storeId));
    }

    #[Config('hryvinskyi_cookie_consent/gate/script_guard', '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheSettingOffNeitherIsPrinted(): void
    {
        $this->store(RuleTarget::ScriptSrc, 'tracker.example', 'marketing', 'Ads');
        $this->forget();
        $storeId = $this->defaultStoreId();

        $script = $this->assembler()->forStore($storeId);

        self::assertStringNotContainsString("parts['guard-script']=", $script);
        self::assertStringNotContainsString("parts['rule']=", $script);
        self::assertArrayNotHasKey('guard-script', $this->parts($storeId));
    }

    /**
     * The script guard, its library and the guard as the pool holds it, built by the container over a rule set
     *
     * @param StoreRuleSetInterface $rules
     * @return array{0: RuntimePartInterface, 1: RuntimePartInterface, 2: RuntimePartInterface}
     */
    private function scriptGuardOver(StoreRuleSetInterface $rules): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $guard = $objectManager->create(ScriptGuardPart::class, ['rules' => $rules]);
        self::assertInstanceOf(RuntimePartInterface::class, $guard);
        $library = $objectManager->create(
            'HryvinskyiCookieConsentRuntimeLibraryRule',
            ['users' => ['guard-script' => $guard]]
        );
        self::assertInstanceOf(RuntimePartInterface::class, $library);
        $wrapped = $objectManager->create(
            'HryvinskyiCookieConsentRuntimePartGuardScript',
            ['part' => $guard, 'library' => $library]
        );
        self::assertInstanceOf(RuntimePartInterface::class, $wrapped);

        return [$guard, $library, $wrapped];
    }

    /**
     * Store a rule and answer its id
     *
     * @param RuleTarget $target
     * @param string $pattern
     * @param string $categoryCode
     * @param string $label
     * @return int
     */
    private function store(RuleTarget $target, string $pattern, string $categoryCode, string $label): int
    {
        $stored = $this->get(BlockingRuleRepositoryInterface::class)->save(
            $this->get(BlockingRuleFactoryInterface::class)->create($target, $pattern, $categoryCode, $label)
        );
        $ruleId = $stored->getId();
        self::assertNotNull($ruleId);

        return $ruleId;
    }

    /**
     * Announce a change for every store, flush it and drop the assembled script, so the next read builds anew
     *
     * @return void
     */
    private function forget(): void
    {
        $change = $this->get(PolicyChangeInterface::class);
        $change->announce();
        $change->flush();
        $this->assembler()->_resetState();
    }

    /**
     * The part slices of the store's settings document
     *
     * @param int $storeId
     * @return array<array-key, mixed>
     */
    private function parts(int $storeId): array
    {
        $document = json_decode(
            $this->get(SettingsDocumentInterface::class)->forStore($storeId),
            true,
            64,
            JSON_THROW_ON_ERROR
        );
        self::assertIsArray($document);
        self::assertIsArray($document['parts'] ?? null);

        return $document['parts'];
    }

    private function assembler(): RuntimeAssembler
    {
        $assembler = $this->get(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeAssembler::class, $assembler);

        return $assembler;
    }

    private function defaultStoreId(): int
    {
        return (int) $this->get(StoreManagerInterface::class)->getDefaultStoreView()?->getId();
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
