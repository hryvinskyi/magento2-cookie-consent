<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\PolicyCacheTag;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\RuleSetDocument;
use Hryvinskyi\CookieConsent\Model\Rule\StoredRuleSource;
use Hryvinskyi\CookieConsent\Model\Rule\StoreRuleSet;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSetFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * A store's rule set: every source's rules in pool order and source order, only into the categories the store's
 * policy holds, labels worded for the store in one call, collected once and then served from the cache and from
 * memory; a source at fault is left out as a whole and logged, the others still count
 */
class StoreRuleSetTest extends TestCase
{
    private const STORE = 1;
    private const OTHER_STORE = 2;

    /**
     * @var StorefrontPolicyInterface
     */
    private StorefrontPolicyInterface $policies;

    /**
     * @var PhraseTranslatorInterface
     */
    private PhraseTranslatorInterface $translator;

    /**
     * @var PhraseTranslatorFake
     */
    private PhraseTranslatorFake $translations;

    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->policies = new StorefrontPolicyFake($this->policy(['necessary', 'statistics', 'marketing']));
        $this->translations = new PhraseTranslatorFake();
        $this->translator = $this->translations;
        $this->cache = new ConsentCacheFake();
        $this->logger = new LoggerFake();
    }

    public function testRulesComeInPoolOrderThenInEachSourcesOrder(): void
    {
        $ruleSet = $this->ruleSet([
            'first' => new BlockingRuleSourceFake('first', [
                $this->rule(RuleTarget::ScriptSrc, 'b.example.com'),
                $this->rule(RuleTarget::ScriptInline, 'pixel('),
            ]),
            'second' => new BlockingRuleSourceFake('second', [$this->rule(RuleTarget::ScriptSrc, 'a.example.com')]),
        ]);

        self::assertSame(['b.example.com', 'pixel(', 'a.example.com'], $this->patterns($ruleSet->rulesForStore(1)));
    }

    public function testStoredRulesComeFirstAndOnlyTheActiveOnes(): void
    {
        $stored = new StoredRuleSource(
            new BlockingRuleRepositoryFake([
                new BlockingRuleFake(RuleTarget::ScriptSrc, 'kept.example.com', 'marketing', '', true, 1),
                new BlockingRuleFake(RuleTarget::ScriptSrc, 'paused.example.com', 'marketing', '', false, 2),
            ]),
            new RulePatternFactoryFake(),
            new RuleEntryFactoryFake(),
            $this->logger
        );
        $ruleSet = $this->ruleSet([
            'stored' => $stored,
            'vendor' => new BlockingRuleSourceFake('vendor', [$this->rule(RuleTarget::ScriptSrc, 'v.example.com')]),
        ]);

        self::assertSame(['kept.example.com', 'v.example.com'], $this->patterns($ruleSet->rulesForStore(self::STORE)));
    }

    public function testARuleIntoACategoryThePolicyDoesNotHoldIsDropped(): void
    {
        $this->policies = new StorefrontPolicyFake($this->policy(['necessary', 'marketing']));
        $ruleSet = $this->ruleSet([
            'source' => new BlockingRuleSourceFake('source', [
                $this->rule(RuleTarget::ScriptSrc, 'inactive.example.com', 'statistics'),
                $this->rule(RuleTarget::ScriptSrc, 'unknown.example.com', 'nobody_has_it'),
                $this->rule(RuleTarget::ScriptSrc, 'kept.example.com', 'marketing'),
                $this->rule(RuleTarget::ScriptSrc, 'exempt.example.com', 'necessary'),
            ]),
        ]);

        self::assertSame(
            ['kept.example.com', 'exempt.example.com'],
            $this->patterns($ruleSet->rulesForStore(self::STORE))
        );
    }

    public function testAThrowingSourceIsLeftOutAndLoggedAndTheOthersStand(): void
    {
        $ruleSet = $this->ruleSet([
            'broken' => new BlockingRuleSourceFake('broken', [], new \RuntimeException('A setting is broken.')),
            'typed' => new BlockingRuleSourceFake('typed', [], new \TypeError('A type error deep inside.')),
            'working' => new BlockingRuleSourceFake('working', [$this->rule(RuleTarget::ScriptSrc, 'ok.example.com')]),
        ]);

        self::assertSame(['ok.example.com'], $this->patterns($ruleSet->rulesForStore(self::STORE)));
        self::assertSame(['broken', 'typed'], $this->loggedSources());
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertInstanceOf(\RuntimeException::class, $this->logger->records[0]['context']['exception']);
    }

    public function testASourceReturningSomethingThatIsNotARuleIsLeftOutAsAWhole(): void
    {
        $good = $this->rule(RuleTarget::ScriptSrc, 'good.example.com');
        $ruleSet = $this->ruleSet([
            'mixed' => new BlockingRuleSourceFake('mixed', [$good, 'not.a.rule.example.com']),
            'keyed' => new BlockingRuleSourceFake('keyed', ['first' => $good]),
            'working' => new BlockingRuleSourceFake('working', [$this->rule(RuleTarget::ScriptSrc, 'ok.example.com')]),
        ]);

        self::assertSame(['ok.example.com'], $this->patterns($ruleSet->rulesForStore(self::STORE)));
        self::assertSame(['mixed', 'keyed'], $this->loggedSources());
    }

    public function testASourceWithACodeOutsideTheGrammarOrATakenCodeIsLeftOut(): void
    {
        $ruleSet = $this->ruleSet([
            'first' => new BlockingRuleSourceFake('vendor', [$this->rule(RuleTarget::ScriptSrc, 'one.example.com')]),
            'second' => new BlockingRuleSourceFake('vendor', [$this->rule(RuleTarget::ScriptSrc, 'two.example.com')]),
            'third' => new BlockingRuleSourceFake('Bad Code', [$this->rule(RuleTarget::ScriptSrc, 'x.example.com')]),
        ]);

        self::assertSame(['one.example.com'], $this->patterns($ruleSet->rulesForStore(self::STORE)));
        self::assertSame(['vendor', 'Bad Code'], $this->loggedSources());
    }

    public function testLabelsAreWordedForTheStoreInOneCall(): void
    {
        $ruleSet = $this->ruleSet([
            'first' => new BlockingRuleSourceFake('first', [
                $this->rule(RuleTarget::EmbedSrc, 'video.example.com', label: 'Video player'),
                $this->rule(RuleTarget::ScriptSrc, 'plain.example.com'),
            ]),
            'second' => new BlockingRuleSourceFake('second', [
                $this->rule(RuleTarget::EmbedSrc, 'video.example.org', label: 'Video player'),
                $this->rule(RuleTarget::EmbedSrc, 'maps.example.com', label: 'Map'),
            ]),
        ]);

        $rules = $ruleSet->rulesForStore(self::STORE);

        self::assertSame(['1:Video player', '', '1:Video player', '1:Map'], $this->labels($rules));
        self::assertSame([[self::STORE, ['Video player', 'Map']]], $this->translations->calls);
    }

    public function testTitlesAreWordedWithTheLabelsAndEveryOtherFieldIsKept(): void
    {
        $ruleSet = $this->ruleSet([
            'source' => new BlockingRuleSourceFake('source', [
                (new RuleEntryFactoryFake())->create(
                    (new RulePatternFactoryFake())->create(RuleTarget::EmbedSrc, 'video.example.com/embed'),
                    'marketing',
                    'Example videos',
                    4,
                    false,
                    'Example video',
                    'Example Video'
                ),
                (new RuleEntryFactoryFake())->create(
                    (new RulePatternFactoryFake())->create(RuleTarget::EmbedSrc, 'maps.example.com'),
                    'marketing',
                    '',
                    5,
                    true,
                    'Map',
                    ''
                ),
            ]),
        ]);

        $rules = $ruleSet->rulesForStore(self::STORE);

        self::assertSame([[self::STORE, ['Example videos', 'Example video', 'Map']]], $this->translations->calls);
        self::assertSame(
            [
                ['1:Example videos', 4, false, '1:Example video', 'Example Video'],
                ['', 5, true, '1:Map', ''],
            ],
            array_map(
                static fn (BlockingRuleDataInterface $rule): array => [
                    $rule->getLabel(),
                    $rule->getRuleId(),
                    $rule->hasPlaceholder(),
                    $rule->getPlaceholderTitle(),
                    $rule->getProvider(),
                ],
                $rules
            )
        );
    }

    public function testNoLabelsAskTheTranslatorNothing(): void
    {
        $this->ruleSet([
            'source' => new BlockingRuleSourceFake('source', [$this->rule(RuleTarget::ScriptSrc, 'example.com')]),
        ])->rulesForStore(self::STORE);

        self::assertSame([], $this->translations->calls);
    }

    public function testTheRuleSetAnswersEachTargetFromTheRules(): void
    {
        $ruleSet = $this->ruleSet([
            'source' => new BlockingRuleSourceFake('source', [
                $this->rule(RuleTarget::ScriptSrc, '*.example.com', 'statistics', 'Wide'),
                $this->rule(RuleTarget::ScriptInline, 'pixel(', 'marketing', 'Pixel'),
                $this->rule(RuleTarget::EmbedSrc, 'maps.example.com', 'marketing', 'Map'),
            ]),
            'narrow' => new BlockingRuleSourceFake('narrow', [
                $this->rule(RuleTarget::ScriptSrc, 'cdn.example.com', 'necessary', 'Exempt'),
            ]),
        ])->forStore(self::STORE);

        self::assertSame('necessary', $ruleSet->forScript('https://cdn.example.com/lib.js')?->getCategoryCode());
        self::assertSame('statistics', $ruleSet->forScript('https://www.example.com/a.js')?->getCategoryCode());
        self::assertSame('1:Pixel', $ruleSet->forInlineScript('pixel("init", "1");')?->getLabel());
        self::assertSame('marketing', $ruleSet->forEmbed('https://maps.example.com/embed')?->getCategoryCode());
        self::assertNull($ruleSet->forEmbed('https://elsewhere.example.org/'));
    }

    public function testItIsCollectedOnceAndThenServedFromTheCacheTaggedWithTheStore(): void
    {
        $source = new BlockingRuleSourceFake('source', [$this->rule(RuleTarget::ScriptSrc, 'example.com', label: 'X')]);

        $first = $this->ruleSet(['source' => $source])->rulesForStore(self::STORE);
        $second = $this->ruleSet(['source' => $source])->rulesForStore(self::STORE);

        self::assertSame([self::STORE], $source->asked, 'A fresh reader on a warm cache collects nothing.');
        self::assertSame($this->patterns($first), $this->patterns($second));
        self::assertSame($this->labels($first), $this->labels($second));
        self::assertSame(1, $this->cache->saves);
        self::assertSame(
            ['hryvinskyi_cookie_consent_' . self::STORE],
            $this->cache->entries[StoreRuleSet::CACHE_ID_PREFIX . self::STORE]['tags']
        );
        self::assertCount(1, $this->translations->calls);
    }

    public function testEachStoreHasItsOwnEntry(): void
    {
        $source = new BlockingRuleSourceFake('source', [$this->rule(RuleTarget::ScriptSrc, 'example.com')]);
        $ruleSet = $this->ruleSet(['source' => $source]);

        $ruleSet->rulesForStore(self::STORE);
        $ruleSet->rulesForStore(self::OTHER_STORE);

        self::assertSame([self::STORE, self::OTHER_STORE], $source->asked);
        self::assertArrayHasKey(StoreRuleSet::CACHE_ID_PREFIX . self::OTHER_STORE, $this->cache->entries);
    }

    public function testWithinARequestTheRulesAndTheRuleSetAreKeptInMemory(): void
    {
        $ruleSet = $this->ruleSet([
            'source' => new BlockingRuleSourceFake('source', [$this->rule(RuleTarget::ScriptSrc, 'example.com')]),
        ]);

        $set = $ruleSet->forStore(self::STORE);
        $ruleSet->rulesForStore(self::STORE);

        self::assertSame($set, $ruleSet->forStore(self::STORE));
        self::assertSame(1, $this->cache->loads);
    }

    public function testForgettingDropsWhatWasKeptInMemory(): void
    {
        $ruleSet = $this->ruleSet([
            'source' => new BlockingRuleSourceFake('source', [$this->rule(RuleTarget::ScriptSrc, 'example.com')]),
        ]);
        $set = $ruleSet->forStore(self::STORE);

        $ruleSet->forget();

        self::assertNotSame($set, $ruleSet->forStore(self::STORE));
        self::assertSame(2, $this->cache->loads);
    }

    public function testAMalformedCachedDocumentIsIgnoredAndRebuilt(): void
    {
        $id = StoreRuleSet::CACHE_ID_PREFIX . self::STORE;
        $this->cache->entries[$id] = ['data' => '{"v":1,"rules":[{"target":"script_src"}]}', 'tags' => []];
        $source = new BlockingRuleSourceFake('source', [$this->rule(RuleTarget::ScriptSrc, 'example.com')]);

        $rules = $this->ruleSet(['source' => $source])->rulesForStore(self::STORE);

        self::assertSame(['example.com'], $this->patterns($rules));
        self::assertSame([self::STORE], $source->asked);
        self::assertSame(['hryvinskyi_cookie_consent_' . self::STORE], $this->cache->entries[$id]['tags']);
        self::assertSame(['example.com'], $this->patterns($this->ruleSet([])->rulesForStore(self::STORE)));
    }

    public function testAPolicyThatCannotBeBuiltIsPassedOnAndNothingIsCached(): void
    {
        $this->policies = new class implements StorefrontPolicyInterface {
            public function forStore(int $storeId): PolicyInterface
            {
                throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
            }
        };
        $source = new BlockingRuleSourceFake('source', [$this->rule(RuleTarget::ScriptSrc, 'example.com')]);

        try {
            $this->ruleSet(['source' => $source])->forStore(self::STORE);
            self::fail('A rule set was built without a policy.');
        } catch (PolicyUnavailableException $exception) {
            self::assertSame(PolicyUnavailableReason::InvalidPolicy, $exception->getReason());
        }
        self::assertSame([], $source->asked);
        self::assertSame([], $this->cache->entries);
    }

    public function testWordingThatCannotBeReadMakesThePolicyUnavailableAndNothingIsCached(): void
    {
        $this->translator = new class implements PhraseTranslatorInterface {
            public function inStore(int $storeId, array $phrases): array
            {
                throw new StoreEnvironmentException('The store has no storefront.');
            }

            public function inCurrentLocale(array $phrases): array
            {
                return [];
            }
        };

        try {
            $this->ruleSet([
                'source' => new BlockingRuleSourceFake('source', [
                    $this->rule(RuleTarget::ScriptSrc, 'example.com', label: 'Video'),
                ]),
            ])->rulesForStore(self::STORE);
            self::fail('Rules were built without their wording.');
        } catch (PolicyUnavailableException $exception) {
            self::assertSame(PolicyUnavailableReason::StoreEnvironment, $exception->getReason());
            self::assertInstanceOf(StoreEnvironmentException::class, $exception->getPrevious());
        }
        self::assertSame([], $this->cache->entries);
    }

    /**
     * @param array<string, BlockingRuleSourceFake|StoredRuleSource> $sources
     */
    private function ruleSet(array $sources): StoreRuleSet
    {
        return new StoreRuleSet(
            new RuleCollector(
                $this->policies,
                $this->translator,
                new RuleEntryFactoryFake(),
                new CategoryCodeGrammar(),
                $this->logger,
                $sources
            ),
            new RuleSetFactoryFake(),
            $this->cache,
            new RuleSetDocument(new RulePatternFactoryFake(), new RuleEntryFactoryFake()),
            new PolicyCacheTag()
        );
    }

    /**
     * @param list<string> $codes the first is the essential category
     */
    private function policy(array $codes): PolicyInterface
    {
        $categories = [];
        foreach ($codes as $index => $code) {
            $categories[] = (new PolicyCategoryFactoryFake())->create($code, $index === 0, ucfirst($code), 'About');
        }

        return (new PolicyFactoryFake())->create(ConsentModel::OptIn, 1, 86400, $categories);
    }

    private function rule(
        RuleTarget $target,
        string $pattern,
        string $code = 'marketing',
        string $label = ''
    ): BlockingRuleDataInterface {
        return (new BlockingRuleDataFactoryFake())->create(
            (new RulePatternFactoryFake())->create($target, $pattern),
            $code,
            $label
        );
    }

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<string>
     */
    private function patterns(array $rules): array
    {
        return array_map(
            static fn (BlockingRuleDataInterface $rule): string => $rule->getPattern()->getValue(),
            $rules
        );
    }

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<string>
     */
    private function labels(array $rules): array
    {
        return array_map(static fn (BlockingRuleDataInterface $rule): string => $rule->getLabel(), $rules);
    }

    /**
     * The codes of the sources the log says were left out, in order
     *
     * @return list<string>
     */
    private function loggedSources(): array
    {
        $sources = [];
        foreach ($this->logger->records as $record) {
            $source = $record['context']['source'] ?? null;
            if (is_string($source)) {
                $sources[] = $source;
            }
        }

        return $sources;
    }
}
