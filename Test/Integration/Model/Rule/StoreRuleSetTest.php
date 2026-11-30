<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\StoredRuleSource;
use Hryvinskyi\CookieConsent\Model\Rule\StoreRuleSet;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture\ContributedRuleSource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture\ThrowingRuleSource;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A store's rule set through the real container, database and cache type: stored rules and contributed ones answer
 * every target, a warm read runs no query, a committed save is read once the change is flushed, and a failing
 * source leaves the others working
 *
 * The module's cache type is switched on and emptied for each test and put back afterwards, emptied again; the shared
 * readers are reset and the announcements a test made are flushed, so no test sees another's rules.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class StoreRuleSetTest extends TestCase
{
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
        $this->policyChange()->flush();
        $this->resetShared();
        $this->cacheType->restore();
    }

    public function testStoredRulesAnswerAScriptAddressAnInlineTextAndAnEmbedAddress(): void
    {
        $this->store(RuleTarget::ScriptSrc, 'scripts.tracker.example', 'marketing', 'Tracker');
        $this->store(RuleTarget::ScriptInline, 'pixel("init"', 'marketing', 'Pixel');
        $this->store(RuleTarget::EmbedSrc, 'www.video.example/embed/', 'preferences', 'Video player');
        $this->store(RuleTarget::EmbedSrc, 'paused.example', 'preferences', '', false);
        $this->policyChange()->flush();

        $ruleSet = $this->fresh()->forStore($this->storeId());

        $script = $ruleSet->forScript('https://Scripts.Tracker.example/t.js?id=1');
        self::assertSame(['marketing', 'Tracker'], [$script?->getCategoryCode(), $script?->getLabel()]);
        $inline = $ruleSet->forInlineScript('!function(){pixel("init","1")}()');
        self::assertSame('marketing', $inline?->getCategoryCode());
        $embed = $ruleSet->forEmbed('https://www.video.example/embed/abc');
        self::assertSame(['preferences', 'Video player'], [$embed?->getCategoryCode(), $embed?->getLabel()]);
        self::assertNull($ruleSet->forEmbed('https://paused.example/'), 'An inactive rule holds nothing back.');
        self::assertNull($ruleSet->forScript('https://www.store.example/static/app.js'));
    }

    public function testAStoredRuleReachesTheRuleSetAsOneEntryPerAddressWithItsId(): void
    {
        $factory = $this->objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $rule = $factory->create(RuleTarget::EmbedSrc, 'video.example.com/embed', 'marketing', 'Example videos');
        $rule->setPatterns(['video.example.com/embed', 'video-nocookie.example.com/embed', 'vid.example.net'])
            ->setPlaceholderTitle('Example video')
            ->setProvider('Example Video');
        $id = (int) $this->repository()->save($rule)->getId();
        $this->policyChange()->flush();

        $reader = $this->fresh();
        $entries = array_values(array_filter(
            $reader->rulesForStore($this->storeId()),
            static fn (BlockingRuleDataInterface $entry): bool => $entry->getRuleId() === $id
        ));

        self::assertSame(
            ['video.example.com/embed', 'video-nocookie.example.com/embed', 'vid.example.net'],
            array_map(
                static fn (BlockingRuleDataInterface $entry): string => $entry->getPattern()->getValue(),
                $entries
            )
        );
        $match = $reader->forStore($this->storeId())->forEmbed('https://video-nocookie.example.com/embed/x');
        self::assertSame(
            [$id, 'Example videos', true, 'Example video', 'Example Video'],
            [
                $match?->getRuleId(),
                $match?->getLabel(),
                $match?->hasPlaceholder(),
                $match?->getPlaceholderTitle(),
                $match?->getProvider(),
            ]
        );
    }

    public function testAnExactHostOfAnotherSourceWinsOverAStoredWildcardHost(): void
    {
        $this->store(RuleTarget::ScriptSrc, '*.cdn.example', 'statistics', 'Wide');
        $this->policyChange()->flush();
        $contributed = $this->objectManager->create(ContributedRuleSource::class, [
            'code' => 'contributed',
            'rules' => [['script_src', 'libs.cdn.example', 'necessary', 'Library']],
        ]);

        $ruleSet = $this->withSources(['contributed' => $contributed])->forStore($this->storeId());

        self::assertSame('necessary', $ruleSet->forScript('https://libs.cdn.example/lib.js')?->getCategoryCode());
        self::assertSame('statistics', $ruleSet->forScript('https://img.cdn.example/pixel.js')?->getCategoryCode());
    }

    public function testAFailingSourceLeavesTheStoredRulesWorking(): void
    {
        $this->store(RuleTarget::ScriptSrc, 'ads.example', 'marketing', 'Ads');
        $this->policyChange()->flush();

        $ruleSet = $this->withSources([
            'failing' => $this->objectManager->create(ThrowingRuleSource::class),
        ])->forStore($this->storeId());

        self::assertSame('marketing', $ruleSet->forScript('https://ads.example/a.js')?->getCategoryCode());
    }

    public function testARuleIntoAnInactiveCategoryIsLeftOut(): void
    {
        $this->store(RuleTarget::ScriptSrc, 'prefs.example', 'preferences', '');
        $categories = $this->objectManager->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $categories);
        $categories->save($categories->getByCode('preferences')->setActive(false));
        $this->policyChange()->flush();

        self::assertNull($this->fresh()->forStore($this->storeId())->forScript('https://prefs.example/p.js'));
    }

    public function testAFreshReaderOnAWarmCacheRunsNoQuery(): void
    {
        $this->store(RuleTarget::ScriptSrc, 'ads.example', 'marketing', 'Ads');
        $this->policyChange()->flush();
        $storeId = $this->storeId();
        $warmed = $this->fresh()->rulesForStore($storeId);
        $reader = $this->fresh();

        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $rules = $reader->rulesForStore($storeId);
            $reader->forStore($storeId);
        } finally {
            $profiler->setEnabled(false);
        }

        self::assertSame(0, $profiler->getTotalNumQueries());
        self::assertCount(count($warmed), $rules);
        self::assertSame('ads.example', $rules[0]->getPattern()->getValue());
    }

    public function testASavedRuleChangesTheAnswerOnlyOnceTheChangeIsFlushed(): void
    {
        $storeId = $this->storeId();
        $script = 'https://late.example/l.js';
        self::assertNull($this->shared()->forStore($storeId)->forScript($script));

        $this->store(RuleTarget::ScriptSrc, 'late.example', 'statistics', '');

        self::assertNull(
            $this->fresh()->forStore($storeId)->forScript($script),
            'Until the change is flushed, the cached rules stand.'
        );
        self::assertNull($this->shared()->forStore($storeId)->forScript($script));

        $this->policyChange()->flush();

        self::assertSame('statistics', $this->fresh()->forStore($storeId)->forScript($script)?->getCategoryCode());
        self::assertSame(
            'statistics',
            $this->shared()->forStore($storeId)->forScript($script)?->getCategoryCode(),
            'The shared reader forgets what it kept when the change is flushed.'
        );
    }

    public function testADeletedRuleStopsHoldingBackOnceTheChangeIsFlushed(): void
    {
        $rule = $this->store(RuleTarget::EmbedSrc, 'gone.example', 'marketing', '');
        $this->policyChange()->flush();
        $storeId = $this->storeId();
        self::assertNotNull($this->shared()->forStore($storeId)->forEmbed('https://gone.example/'));

        $this->repository()->deleteById($rule);
        $this->policyChange()->flush();

        self::assertNull($this->shared()->forStore($storeId)->forEmbed('https://gone.example/'));
    }

    /**
     * Store a rule through the repository and return its id
     *
     * @param RuleTarget $target
     * @param string $pattern
     * @param string $categoryCode
     * @param string $label
     * @param bool $active
     * @return int
     */
    private function store(
        RuleTarget $target,
        string $pattern,
        string $categoryCode,
        string $label,
        bool $active = true
    ): int {
        $factory = $this->objectManager->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);

        return (int) $this->repository()
            ->save($factory->create($target, $pattern, $categoryCode, $label, $active))
            ->getId();
    }

    /**
     * A reader of its own whose pool is the stored rules followed by the sources given
     *
     * @param array<string, mixed> $sources as the container built them
     * @return StoreRuleSetInterface
     */
    private function withSources(array $sources): StoreRuleSetInterface
    {
        $collector = $this->objectManager->create(RuleCollector::class, [
            'sources' => ['stored' => $this->objectManager->get(StoredRuleSource::class)] + $sources,
        ]);
        $reader = $this->objectManager->create(StoreRuleSetInterface::class, ['collector' => $collector]);
        self::assertInstanceOf(StoreRuleSetInterface::class, $reader);

        return $reader;
    }

    private function fresh(): StoreRuleSetInterface
    {
        $reader = $this->objectManager->create(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSetInterface::class, $reader);

        return $reader;
    }

    private function shared(): StoreRuleSet
    {
        $reader = $this->objectManager->get(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSet::class, $reader);

        return $reader;
    }

    private function resetShared(): void
    {
        $this->shared()->_resetState();
        $policy = $this->objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $policy);
        $policy->_resetState();
    }

    private function repository(): BlockingRuleRepositoryInterface
    {
        $repository = $this->objectManager->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);

        return $repository;
    }

    private function policyChange(): PolicyChangeInterface
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);

        return $change;
    }

    private function profiler(): \Zend_Db_Profiler
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);

        return $connection->getProfiler();
    }

    private function storeId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
