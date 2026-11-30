<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSources;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourceFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The pool reads every catalogue in its order, leaves out a catalogue at fault as a whole and logs it with its code,
 * and keeps one entry per storage kind and pattern, the first
 */
class KnownTrackerSourcesTest extends TestCase
{
    /**
     * @var KnownTrackerFactoryFake
     */
    private KnownTrackerFactoryFake $entries;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->entries = new KnownTrackerFactoryFake();
        $this->logger = new LoggerFake();
    }

    public function testEntriesComeInPoolOrderThenInEachCataloguesOrder(): void
    {
        $sources = $this->pool([
            'first' => new KnownTrackerSourceFake('first', [$this->entry('b'), $this->entry('a')]),
            'second' => new KnownTrackerSourceFake('second', [$this->entry('c')]),
        ]);

        self::assertSame(['b', 'a', 'c'], $this->patterns($sources->entries()));
        self::assertSame([], $this->logger->records);
    }

    public function testAnEmptyPoolHasNoEntries(): void
    {
        self::assertSame([], $this->pool([])->entries());
    }

    public function testACatalogueThatThrowsIsLeftOutAndLoggedWithItsCodeAndTheOthersStillAnswer(): void
    {
        $failure = new \RuntimeException('broken');
        $sources = $this->pool([
            'first' => new KnownTrackerSourceFake('first', [$this->entry('a')]),
            'broken' => new KnownTrackerSourceFake('broken', [$this->entry('x')], $failure),
            'last' => new KnownTrackerSourceFake('last', [$this->entry('z')]),
        ]);

        self::assertSame(['a', 'z'], $this->patterns($sources->entries()));
        self::assertCount(1, $this->logger->records);
        $record = $this->logger->records[0];
        self::assertSame(LogLevel::CRITICAL, $record['level']);
        self::assertStringContainsString('broken', $record['message']);
        self::assertSame('broken', $record['context']['source']);
        self::assertSame($failure, $record['context']['exception']);
    }

    public function testACatalogueWhoseCodeCannotBeReadIsLoggedUnderItsPoolName(): void
    {
        $sources = $this->pool([
            'pool_name' => new KnownTrackerSourceFake('ignored', [], new \RuntimeException('no code'), true),
            'last' => new KnownTrackerSourceFake('last', [$this->entry('z')]),
        ]);

        self::assertSame(['z'], $this->patterns($sources->entries()));
        self::assertSame('pool_name', $this->logger->records[0]['context']['source']);
    }

    public function testACatalogueWhoseCodeIsOutsideTheGrammarIsLeftOut(): void
    {
        $sources = $this->pool([
            'bad' => new KnownTrackerSourceFake('Bad-Code', [$this->entry('a')]),
            'good' => new KnownTrackerSourceFake('good', [$this->entry('b')]),
        ]);

        self::assertSame(['b'], $this->patterns($sources->entries()));
        self::assertSame('Bad-Code', $this->logger->records[0]['context']['source']);
    }

    public function testASecondCatalogueWithATakenCodeIsLeftOut(): void
    {
        $sources = $this->pool([
            'one' => new KnownTrackerSourceFake('same', [$this->entry('a')]),
            'two' => new KnownTrackerSourceFake('same', [$this->entry('b')]),
        ]);

        self::assertSame(['a'], $this->patterns($sources->entries()));
        self::assertCount(1, $this->logger->records);
    }

    public function testACatalogueThatReturnsAnythingButEntriesIsLeftOutAsAWhole(): void
    {
        $sources = $this->pool([
            'mixed' => new KnownTrackerSourceFake('mixed', [$this->entry('a'), 'not an entry']),
            'keyed' => new KnownTrackerSourceFake('keyed', ['x' => $this->entry('k')]),
            'good' => new KnownTrackerSourceFake('good', [$this->entry('b')]),
        ]);

        self::assertSame(['b'], $this->patterns($sources->entries()));
        self::assertCount(2, $this->logger->records);
        self::assertSame('mixed', $this->logger->records[0]['context']['source']);
        self::assertSame('keyed', $this->logger->records[1]['context']['source']);
    }

    public function testOfTwoEntriesWithTheSameKindAndPatternTheFirstIsKept(): void
    {
        $first = $this->entry('same');
        $sources = $this->pool([
            'one' => new KnownTrackerSourceFake('one', [$first, $this->entry('same')]),
            'two' => new KnownTrackerSourceFake('two', [
                $this->entry('same'),
                $this->entry('same', StorageKind::LocalStorage),
            ]),
        ]);

        $entries = $sources->entries();
        self::assertCount(2, $entries);
        self::assertSame($first, $entries[0]);
        self::assertSame(StorageKind::LocalStorage, $entries[1]->getStorageKind());
        self::assertSame([], $this->logger->records, 'A repeated entry is no fault of a catalogue.');
    }

    /**
     * @param array<string, KnownTrackerSourceInterface> $sources
     */
    private function pool(array $sources): KnownTrackerSources
    {
        return new KnownTrackerSources(new CategoryCodeGrammar(), $this->logger, $sources);
    }

    private function entry(string $pattern, StorageKind $kind = StorageKind::Cookie): KnownTrackerInterface
    {
        return $this->entries->entry($pattern, $kind);
    }

    /**
     * @param list<KnownTrackerInterface> $entries
     * @return list<string>
     */
    private function patterns(array $entries): array
    {
        return array_map(static fn (KnownTrackerInterface $entry): string => $entry->getPattern(), $entries);
    }
}
