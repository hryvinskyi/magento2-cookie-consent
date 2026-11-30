<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Check;

use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\StorefrontCheckItem;
use Hryvinskyi\CookieConsent\Model\Status\CheckRecency;
use Hryvinskyi\CookieConsent\Model\Status\Fact\StorefrontCheckFact;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\AttentionItemFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\StatusFactFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The storefront check on the Overview: the status card's fact of how the last run went and how long ago, and the
 * attention item when that word is stale or bad, both read from the newest finished run of the store views asked about
 */
class StorefrontCheckTest extends TestCase
{
    private const NOW = 1_794_668_400;
    private const DAY = 86_400;

    /**
     * @return array<string, array{0: list<string>, 1: int, 2: string}>
     */
    public static function facts(): array
    {
        return [
            'passed today' => [['passed', 'skipped'], 3_600, 'Passed today'],
            'passed yesterday' => [['passed'], self::DAY + 60, 'Passed yesterday'],
            'passed 12 days ago' => [['passed'], 12 * self::DAY + 5, 'Passed 12 days ago'],
            'failed today' => [['passed', 'failed'], 60, 'Failed today'],
            'left a check unrun' => [['passed', 'not_run'], 3 * self::DAY, 'Failed 3 days ago'],
            'judged nothing' => [[], 2 * self::DAY, 'Failed 2 days ago'],
        ];
    }

    /**
     * @param list<string> $statuses
     */
    #[DataProvider('facts')]
    public function testTheFactSaysHowTheLastRunWentAndHowLongAgo(array $statuses, int $age, string $value): void
    {
        $fact = $this->fact([1 => ['finishedAt' => self::NOW - $age, 'statuses' => $statuses]]);

        $facts = $fact->facts(1);

        self::assertCount(1, $facts);
        self::assertSame(['storefront_check', 'Storefront check', $value], [
            $facts[0]->getCode(),
            $facts[0]->getLabel(),
            $facts[0]->getValue(),
        ]);
    }

    public function testTheFactSaysNotRunYetWhenNoRunFinished(): void
    {
        self::assertSame('Not run yet', $this->fact([1 => null])->facts(1)[0]->getValue());
    }

    public function testForEveryStoreViewTheNewestRunOfAnyAnswers(): void
    {
        $fact = $this->fact([
            1 => ['finishedAt' => self::NOW - 20 * self::DAY, 'statuses' => ['failed']],
            2 => ['finishedAt' => self::NOW - 2 * self::DAY, 'statuses' => ['passed']],
            3 => null,
        ]);

        self::assertSame('Passed 2 days ago', $fact->facts(null)[0]->getValue());
        self::assertSame('Failed 20 days ago', $fact->facts(1)[0]->getValue());
    }

    public function testNoItemWhileThePassedCheckIsUnderAWeekOld(): void
    {
        $item = $this->item([1 => ['finishedAt' => self::NOW - 6 * self::DAY - 3_000, 'statuses' => ['passed']]]);

        self::assertSame([], $item->items(1));
    }

    public function testANoteOnceThePassedCheckIsAWeekOldOrMore(): void
    {
        $items = $this->item([1 => ['finishedAt' => self::NOW - 12 * self::DAY, 'statuses' => ['passed']]])->items(1);

        self::assertCount(1, $items);
        self::assertSame(AttentionSeverity::Info, $items[0]->getSeverity());
        self::assertSame('The storefront check last ran 12 days ago', $items[0]->getTitle());
        self::assertSame('Run the check', $items[0]->getActionLabel());
        self::assertSame('hryvinskyi_setup_wizard/wizard/index', $items[0]->getActionRoute());
        self::assertSame(['id' => 'cookie_consent'], $items[0]->getActionParams());
    }

    public function testAWarningWhenTheLastRunFailedHoweverRecent(): void
    {
        $items = $this->item([1 => ['finishedAt' => self::NOW - 60, 'statuses' => ['failed']]])->items(1);

        self::assertSame(AttentionSeverity::Warning, $items[0]->getSeverity());
        self::assertSame('The last storefront check found problems', $items[0]->getTitle());
    }

    public function testANoteWhenNoRunEverFinished(): void
    {
        $items = $this->item([1 => null, 2 => null])->items(null);

        self::assertSame(AttentionSeverity::Info, $items[0]->getSeverity());
        self::assertSame('The storefront check has not run yet', $items[0]->getTitle());
    }

    /**
     * @param array<int, array{finishedAt: int, statuses: list<string>}|null> $runs
     */
    private function fact(array $runs): StorefrontCheckFact
    {
        return new StorefrontCheckFact($this->recency($runs), new ClockFake(self::NOW), new StatusFactFactoryFake());
    }

    /**
     * @param array<int, array{finishedAt: int, statuses: list<string>}|null> $runs
     */
    private function item(array $runs): StorefrontCheckItem
    {
        return new StorefrontCheckItem($this->recency($runs), new ClockFake(self::NOW), new AttentionItemFactoryFake());
    }

    /**
     * @param array<int, array{finishedAt: int, statuses: list<string>}|null> $runs
     */
    private function recency(array $runs): CheckRecency
    {
        return new CheckRecency(new LatestCheckFake($runs), new StorefrontStoresFake(array_keys($runs)));
    }
}
