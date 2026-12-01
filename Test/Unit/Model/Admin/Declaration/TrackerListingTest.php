<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerListing;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRow;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\ChangesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use PHPUnit\Framework\TestCase;

/**
 * The trackers of a scope with what changed since the revision: the counts of each kind of change, the moment of the
 * first of them, the lifetime of a choice in days, and the source phrases translated in one call for a store view
 * and not at all for the default texts
 */
class TrackerListingTest extends TestCase
{
    private const FIRST = 1_794_000_000;

    public function testTheDefaultTextsListTheTrackersWithTheChangeCountsAndTheLifetime(): void
    {
        $translator = new PhraseTranslatorFake();

        $listing = $this->listing([$this->row(1, 'Phrase')], $translator)->of(0);

        self::assertSame([1], array_column($listing['trackers'], 'id'));
        self::assertSame(
            ['revision' => 4, 'added' => 2, 'edited' => 1, 'removed' => 1, 'since' => '2026-11-06T21:20:00Z'],
            $listing['changes']
        );
        self::assertSame(365, $listing['lifetimeDays']);
        self::assertSame([], $translator->calls, 'The default texts show the phrase itself.');
        self::assertSame('Phrase', $listing['trackers'][0]['fallback']['purpose']);
    }

    public function testAStoreViewTranslatesEveryPhraseOnceInOneCall(): void
    {
        $translator = new PhraseTranslatorFake();

        $rows = [$this->row(1, 'Phrase'), $this->row(2, 'Phrase'), $this->row(3, '')];

        $listing = $this->listing($rows, $translator)->of(2);

        self::assertSame([[2, ['Phrase']]], $translator->calls);
        self::assertSame('2:Phrase', $listing['trackers'][0]['fallback']['purpose']);
        self::assertSame('', $listing['trackers'][2]['fallback']['purpose']);
    }

    public function testNothingChangedHasNoMoment(): void
    {
        $listing = $this->listing([], new PhraseTranslatorFake(), [])->of(0);

        self::assertSame(
            ['revision' => 4, 'added' => 0, 'edited' => 0, 'removed' => 0, 'since' => null],
            $listing['changes']
        );
    }

    /**
     * @param list<TrackerEditorRowInterface> $rows
     * @param list<array{0: TrackerChangeKind, 1: int}>|null $changes
     */
    private function listing(array $rows, PhraseTranslatorFake $translator, ?array $changes = null): TrackerListing
    {
        $list = new class ($rows) implements TrackerEditorListInterface {
            /**
             * @param list<TrackerEditorRowInterface> $rows
             */
            public function __construct(private readonly array $rows)
            {
            }

            public function forStore(int $storeId): array
            {
                return $this->rows;
            }
        };

        return new TrackerListing(
            $list,
            new TrackerRowsPresenter(new StoreProviderFake()),
            new ChangesFake(4, $changes ?? [
                [TrackerChangeKind::Added, self::FIRST],
                [TrackerChangeKind::Edited, self::FIRST + 10],
                [TrackerChangeKind::Added, self::FIRST + 20],
                [TrackerChangeKind::Removed, self::FIRST + 30],
            ], new \DateTimeImmutable('@0')),
            $translator,
            new ConsentSettingsFake(lifetime: 365 * 86400)
        );
    }

    private function row(int $id, string $phrase): TrackerEditorRowInterface
    {
        return new TrackerEditorRow(
            $id,
            '_t' . $id,
            StorageKind::Cookie,
            'statistics',
            '',
            '',
            false,
            TrackerInterface::ORIGIN_CATALOG,
            null,
            true,
            TrackerInterface::SOURCE_KNOWN,
            new \DateTimeImmutable('@0'),
            $phrase,
            '',
            true,
            false
        );
    }
}
