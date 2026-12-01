<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHost;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HostCoverage;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\UncoveredHosts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSetFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\CatalogueSuggestionRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\ObservationFlagsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\UncoveredHostFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The flagged hosts no active script rule of any store view covers, in the flags' order, each named after the
 * catalogue's provider for the first of its names that has a suggestion, else after itself
 */
class UncoveredHostsTest extends TestCase
{
    /**
     * @var ObservationFlagsFake
     */
    private ObservationFlagsFake $flags;
    /**
     * @var CatalogueSuggestionRowsFake
     */
    private CatalogueSuggestionRowsFake $suggestions;

    /**
     * @var array<int, list<BlockingRuleDataInterface>|null> by store id; null for a store whose rules cannot be read
     */
    private array $rulesByStore = [];

    protected function setUp(): void
    {
        $this->flags = new ObservationFlagsFake([
            $this->flagged('static.example.net', ['_sess_user', '_sess'], ObservationState::Before, 0.31),
            $this->flagged('', ['own_cookie'], ObservationState::Before, 0.9),
            $this->flagged('ct.example.org', ['_pin_un'], ObservationState::Refused, 0.14),
            $this->flagged('cdn.covered.example', ['_covered'], ObservationState::Before, 0.5),
        ]);
        $this->suggestions = new CatalogueSuggestionRowsFake([
            '_sess' => ['provider' => 'Example Analytics', 'category' => 'statistics'],
        ]);
        $this->rulesByStore = [1 => [$this->rule(RuleTarget::ScriptSrc, 'covered.example/tag/')], 2 => []];
    }

    public function testTheUncoveredHostsInTheFlagsOrderWithoutTheShopsOwnPages(): void
    {
        $hosts = $this->uncovered()->list();

        self::assertSame(['static.example.net', 'ct.example.org'], array_map(
            static fn ($host): string => $host->getHost(),
            $hosts
        ));
        self::assertSame([7], $this->flags->asked);
        self::assertSame(['_sess_user', '_sess'], $hosts[0]->getNames());
        self::assertSame(ObservationState::Refused, $hosts[1]->getFlag());
        self::assertSame(0.14, $hosts[1]->getShare());
        self::assertSame(ShareBasis::Reports, $hosts[1]->getShareBasis());
    }

    public function testAHostIsNamedAfterTheCatalogueSuggestionOfTheFirstOfItsNamesThatHasOne(): void
    {
        $hosts = $this->uncovered()->list();

        self::assertSame('Example Analytics', $hosts[0]->getSuggestedName());
        self::assertSame('statistics', $hosts[0]->getSuggestedCategory());
        self::assertSame('ct.example.org', $hosts[1]->getSuggestedName(), 'Without a suggestion, the host.');
        self::assertNull($hosts[1]->getSuggestedCategory());
        self::assertSame([['_sess_user', '_sess', '_pin_un']], $this->suggestions->asked, 'One read for every name.');
    }

    public function testAHostTheCatalogueGivesToTheStoreIsNamedAfterTheStore(): void
    {
        $this->suggestions = new CatalogueSuggestionRowsFake([
            '_pin_un' => ['provider' => TrackerInterface::PROVIDER_STORE, 'category' => 'necessary'],
        ]);

        self::assertSame('Northwind', $this->uncovered()->list()[1]->getSuggestedName());
    }

    public function testARuleOfAnyStoreViewCovers(): void
    {
        $this->rulesByStore[2] = [$this->rule(RuleTarget::ScriptSrc, 'example.org')];

        self::assertSame(['static.example.net'], $this->hostsOf($this->uncovered()->list()));
    }

    public function testOnlyAScriptRuleCovers(): void
    {
        $this->rulesByStore[2] = [
            $this->rule(RuleTarget::EmbedSrc, 'static.example.net'),
            $this->rule(RuleTarget::ScriptInline, 'static.example.net'),
        ];

        self::assertContains('static.example.net', $this->hostsOf($this->uncovered()->list()));
    }

    public function testAStoreViewWhoseRulesCannotBeReadCoversNothing(): void
    {
        $this->rulesByStore[1] = null;

        self::assertContains('cdn.covered.example', $this->hostsOf($this->uncovered()->list()));
    }

    public function testWithEveryHostCoveredNothingIsListedAndNoSuggestionIsRead(): void
    {
        $this->rulesByStore[2] = [
            $this->rule(RuleTarget::ScriptSrc, 'example.net'),
            $this->rule(RuleTarget::ScriptSrc, '*.example.org'),
        ];

        self::assertSame([], $this->uncovered()->list());
        self::assertSame([], $this->suggestions->asked);
    }

    public function testThePeriodIsTheFlagsOwn(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->uncovered()->list(91);
    }

    /**
     * @param list<\Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface> $hosts
     * @return list<string>
     */
    private function hostsOf(array $hosts): array
    {
        return array_map(static fn ($host): string => $host->getHost(), $hosts);
    }

    /**
     * @param string $host
     * @param list<string> $names
     * @param ObservationState $flag
     * @param float $share
     * @return FlaggedHost
     */
    private function flagged(string $host, array $names, ObservationState $flag, float $share): FlaggedHost
    {
        return new FlaggedHost($host, $names, $flag, 10, $share, ShareBasis::Reports);
    }

    private function rule(RuleTarget $target, string $pattern): BlockingRuleDataInterface
    {
        return (new BlockingRuleDataFactoryFake())->create(
            (new RulePatternFactoryFake())->create($target, $pattern),
            'marketing'
        );
    }

    private function uncovered(): UncoveredHosts
    {
        $byStore = $this->rulesByStore;
        $ruleSets = new class ($byStore) implements StoreRuleSetInterface {
            /**
             * @param array<int, list<BlockingRuleDataInterface>|null> $byStore
             */
            public function __construct(private readonly array $byStore)
            {
            }

            public function forStore(int $storeId): RuleSetInterface
            {
                return (new RuleSetFactoryFake())->create($this->rulesForStore($storeId));
            }

            public function rulesForStore(int $storeId): array
            {
                $rules = array_key_exists($storeId, $this->byStore) ? $this->byStore[$storeId] : [];
                if ($rules === null) {
                    throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
                }

                return $rules;
            }
        };

        return new UncoveredHosts(
            $this->flags,
            new StorefrontStoresFake(array_keys($byStore)),
            $ruleSets,
            new HostCoverage(),
            $this->suggestions,
            new UncoveredHostFactoryFake(),
            new StoreProviderFake([0 => 'Northwind'])
        );
    }
}
