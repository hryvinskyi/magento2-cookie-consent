<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Text\OwnTextRule;
use Hryvinskyi\CookieConsent\Model\Text\OwnTexts;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeCollapse;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclarationChanges;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorList;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake\DateTimeImmutableFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Revision\Fake\GeneratedDateFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreLanguagesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ChangeJournalRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ConsentCookieNamesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerChangeFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerEditorRowFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerEditorRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerTextFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The editor lists each tracker with its raw texts, its own-text check, its change mark and whether its retention
 * follows the consent lifetime, reading the rows once and translating once
 */
class TrackerEditorListTest extends TestCase
{
    private const GERMAN = 2;

    /**
     * @var TrackerEditorRowsFake
     */
    private TrackerEditorRowsFake $rows;

    /**
     * @var ChangeJournalRowsFake
     */
    private ChangeJournalRowsFake $journal;

    /**
     * @var PhraseTranslatorFake
     */
    private PhraseTranslatorFake $translator;

    protected function setUp(): void
    {
        GeneratedDateFactoryStandIn::standInForDateFactory();
        $this->rows = new TrackerEditorRowsFake();
        $this->journal = new ChangeJournalRowsFake();
        $this->translator = new PhraseTranslatorFake();
    }

    public function testTheDefaultTextsListEveryTrackerWithItsRawTextsAndMarks(): void
    {
        $this->rows
            ->add(1, 'shop_consent', 'Remembers your choice.', true, TrackerInterface::ORIGIN_CATALOG, source: 'known')
            ->add(2, '_ga', '', false, TrackerInterface::ORIGIN_MANUAL, 'cookie', 'observed')
            ->add(3, '_clsk')
            ->text(2, 0, 'Counts visits.', '2 years')
            ->text(2, self::GERMAN, 'Zählt Besuche.', '2 Jahre');
        $this->journal->append(2, StorageKind::Cookie, '_ga', TrackerChangeKind::Edited, 4);
        $this->journal->append(3, StorageKind::Cookie, '_clsk', TrackerChangeKind::Added, 4);

        $rows = $this->list()->forStore(0);

        self::assertSame([0], $this->rows->reads);
        self::assertSame([1, 2, 3], array_map(static fn ($row) => $row->getId(), $rows));
        $consent = $rows[0];
        self::assertTrue($consent->retentionFollowsLifetime());
        self::assertTrue($consent->isRequired());
        self::assertSame('known', $consent->getSource());
        self::assertSame('Remembers your choice.', $consent->getPurposePhrase());
        self::assertNull($consent->getDefaultText());
        self::assertTrue($consent->hasOwnText(), 'A phrase is the default texts\' own.');
        self::assertFalse($consent->needsText());
        self::assertNull($consent->getChange());

        $ga = $rows[1];
        $gaDefault = $ga->getDefaultText();
        self::assertNotNull($gaDefault);
        self::assertSame('Counts visits.', $gaDefault->getPurpose());
        self::assertSame('2 years', $gaDefault->getRetention());
        self::assertNull($ga->getStoreText(), 'The default texts have no store view\'s text.');
        self::assertSame(TrackerChangeKind::Edited, $ga->getChange());
        self::assertSame('observed', $ga->getSource());
        self::assertFalse($ga->retentionFollowsLifetime());
        self::assertSame(1_700_000_002, $ga->getCreatedAt()->getTimestamp());

        $clsk = $rows[2];
        self::assertTrue($clsk->needsText(), 'No purpose at all.');
        self::assertFalse($clsk->hasOwnText());
        self::assertSame(TrackerChangeKind::Added, $clsk->getChange());
        self::assertSame([], $this->translator->calls, 'The default texts translate nothing.');
    }

    public function testAGermanStoreViewShowsWhichTextsAreItsOwnInOneTranslation(): void
    {
        $this->rows
            ->add(1, '_typed_here')
            ->text(1, 0, 'Counts visits.')
            ->text(1, self::GERMAN, 'Zählt Besuche.', '2 Jahre')
            ->add(2, '_falls_back')
            ->text(2, 0, 'Counts visits.')
            ->add(3, '_phrase', 'Remembers the basket.', false, TrackerInterface::ORIGIN_CATALOG)
            ->add(4, '_phrase_untranslated', 'Untranslated phrase', false, TrackerInterface::ORIGIN_CATALOG)
            ->add(5, '_nothing');
        $this->translator = new class extends PhraseTranslatorFake {
            public function inStore(int $storeId, array $phrases): array
            {
                parent::inStore($storeId, $phrases);
                $wording = [];
                foreach ($phrases as $phrase) {
                    $wording[$phrase] = $phrase === 'Remembers the basket.' ? 'Merkt sich den Warenkorb.' : $phrase;
                }

                return $wording;
            }
        };

        $rows = $this->list()->forStore(self::GERMAN);

        self::assertSame(
            [true, false, true, false, false],
            array_map(static fn (TrackerEditorRowInterface $row): bool => $row->hasOwnText(), $rows)
        );
        self::assertSame(
            [false, true, false, true, true],
            array_map(static fn (TrackerEditorRowInterface $row): bool => $row->needsText(), $rows)
        );
        $storeText = $rows[0]->getStoreText();
        self::assertNotNull($storeText);
        self::assertSame('Zählt Besuche.', $storeText->getPurpose());
        self::assertSame('2 Jahre', $storeText->getRetention());
        self::assertSame(self::GERMAN, $storeText->getStoreId());
        self::assertSame('Counts visits.', $rows[0]->getDefaultText()?->getPurpose());
        self::assertNull($rows[1]->getStoreText());
        self::assertSame(
            [[self::GERMAN, ['Remembers the basket.', 'Untranslated phrase']]],
            $this->translator->calls,
            'Only the phrases a store view falls through to are translated, in one call.'
        );
    }

    public function testOnlyTheCookieUnderTheConfiguredNameFromTheCatalogueFollowsTheLifetime(): void
    {
        $this->rows
            ->add(1, 'shop_consent', '', true, TrackerInterface::ORIGIN_CATALOG, 'local_storage')
            ->add(2, 'old_consent', '', true, TrackerInterface::ORIGIN_CATALOG)
            ->add(3, 'shop_consent', '', true, TrackerInterface::ORIGIN_CATALOG);

        $rows = $this->list()->forStore(0);

        self::assertSame(
            [false, false, true],
            array_map(static fn (TrackerEditorRowInterface $row): bool => $row->retentionFollowsLifetime(), $rows)
        );
    }

    private function list(): TrackerEditorList
    {
        return new TrackerEditorList(
            $this->rows,
            new DeclarationChanges(
                $this->journal,
                new PolicyRevisionFake(4),
                new ChangeCollapse(),
                new TrackerChangeFactoryFake(),
                new DateTimeImmutableFactoryFake()
            ),
            new OwnTexts(
                new OwnTextRule(),
                new StoreLanguagesFake([1 => 'en_US', self::GERMAN => 'de_DE']),
                $this->translator
            ),
            new ConsentCookieNamesFake('shop_consent'),
            new TrackerEditorRowFactoryFake(),
            new TrackerTextFactoryFake(),
            new DateTimeImmutableFactoryFake()
        );
    }
}
