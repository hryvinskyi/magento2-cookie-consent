<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TextCoverageInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration\Fixture\TrackerPhraseTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration\Fixture\TrackerRowsWriter;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The declaration editor's list through the real container and database: raw texts for the default texts and for
 * a German store view, the own-text check, the change marks, and a number of queries that does not grow with the
 * trackers
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class TrackerEditorListTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    #[AppIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testTheDefaultTextsAndAGermanStoreViewListRawTextsAndMarks(): void
    {
        TrackerPhraseTranslation::write();
        $german = TrackerPhraseTranslation::storeId();
        $typed = $this->saved(
            $this->factory()
                ->manual('_cc_editor_typed', StorageKind::Cookie, 'statistics', 'Shop', '', 'Counts.', '1 year')
                ->setText($german, 'Zählt.', '1 Jahr')
        );
        $fallsBack = $this->saved(
            $this->factory()->observed('_cc_editor_english', StorageKind::Cookie, 'statistics', '', '', 'Counts.', '')
        );
        $phrased = $this->saved(
            $this->factory()->known(
                '_cc_editor_phrase',
                StorageKind::LocalStorage,
                'statistics',
                'Shop',
                '',
                TrackerPhraseTranslation::PHRASE,
                'Persistent',
                false
            )
        );
        $bare = $this->saved($this->factory()->manual('_cc_editor_bare', StorageKind::Pixel, 'statistics'));

        $default = $this->byPattern($this->list()->forStore(0));
        $inGerman = $this->byPattern($this->list()->forStore($german));

        $row = $default['_cc_editor_typed'];
        self::assertSame($typed->getId(), $row->getId());
        $defaultText = $row->getDefaultText();
        self::assertNotNull($defaultText);
        self::assertSame('Counts.', $defaultText->getPurpose());
        self::assertSame('1 year', $defaultText->getRetention());
        self::assertNull($row->getStoreText());
        self::assertSame(TrackerInterface::SOURCE_HAND, $row->getSource());
        self::assertSame(TrackerChangeKind::Added, $row->getChange());
        self::assertTrue($row->hasOwnText());
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $default['_cc_editor_english']->getSource());
        self::assertSame(TrackerInterface::SOURCE_KNOWN, $default['_cc_editor_phrase']->getSource());
        self::assertSame(TrackerPhraseTranslation::PHRASE, $default['_cc_editor_phrase']->getPurposePhrase());
        self::assertNull($default['_cc_editor_phrase']->getDefaultText(), 'A phrase is not resolved into a text.');
        self::assertTrue($default['_cc_editor_bare']->needsText());

        $germanText = $inGerman['_cc_editor_typed']->getStoreText();
        self::assertNotNull($germanText);
        self::assertSame('Zählt.', $germanText->getPurpose());
        self::assertSame('1 Jahr', $germanText->getRetention());
        self::assertFalse($inGerman['_cc_editor_typed']->needsText());
        self::assertTrue($inGerman['_cc_editor_english']->needsText(), 'The German view shows the English default.');
        self::assertFalse($inGerman['_cc_editor_phrase']->needsText(), 'The phrase is translated for the view.');
        self::assertTrue($inGerman['_cc_editor_bare']->needsText());

        $coverage = $this->objectManager->get(TextCoverageInterface::class);
        self::assertInstanceOf(TextCoverageInterface::class, $coverage);
        self::assertFalse($coverage->trackerHasOwnText($fallsBack, $german));
        self::assertTrue($coverage->trackerHasOwnText($phrased, $german));
        self::assertFalse($coverage->trackerHasOwnText($bare, $german));
        $stores = $coverage->storesShowingOtherLanguage();
        $germanCoverage = null;
        foreach ($stores as $store) {
            $germanCoverage = $store->getStoreId() === $german ? $store : $germanCoverage;
        }
        self::assertNotNull($germanCoverage, 'The German view shows texts of the default language.');
        self::assertGreaterThan(0, $germanCoverage->getMissingByPart()['trackers'] ?? 0);
    }

    public function testTheListIsInCategoryOrderThenByPatternAndFlagsTheConsentCookie(): void
    {
        $this->saved($this->factory()->manual('_cc_editor_b', StorageKind::Cookie, 'marketing'));
        $this->saved($this->factory()->manual('_cc_editor_a', StorageKind::Cookie, 'marketing'));

        $rows = $this->list()->forStore(0);
        $patterns = array_map(static fn (TrackerEditorRowInterface $row): string => $row->getPattern(), $rows);
        $a = array_search('_cc_editor_a', $patterns, true);
        $b = array_search('_cc_editor_b', $patterns, true);
        self::assertIsInt($a);
        self::assertIsInt($b);
        self::assertLessThan($b, $a);

        $names = $this->objectManager->get(ConsentCookieNamesInterface::class);
        self::assertInstanceOf(ConsentCookieNamesInterface::class, $names);
        $following = array_values(array_filter(
            $rows,
            static fn (TrackerEditorRowInterface $row): bool => $row->retentionFollowsLifetime()
        ));
        self::assertCount(1, $following, 'Only the shop\'s own consent cookie follows the consent lifetime.');
        self::assertSame($names->configured(), $following[0]->getPattern());
        self::assertSame(StorageKind::Cookie, $following[0]->getStorageKind());
    }

    public function testTheNumberOfQueriesIsTheSameFor5And50Trackers(): void
    {
        $writer = $this->objectManager->get(TrackerRowsWriter::class);
        self::assertInstanceOf(TrackerRowsWriter::class, $writer);

        $writer->write(0, 5, 'statistics');
        $withFive = $this->queries();
        $writer->write(5, 50, 'statistics');
        $withFifty = $this->queries();

        self::assertSame($withFive, $withFifty);
        self::assertGreaterThan(0, $withFive);
    }

    /**
     * The queries one listing runs, after one listing has warmed what is cached
     *
     * @return int
     */
    private function queries(): int
    {
        $this->list()->forStore(0);
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);
        $profiler = $connection->getProfiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $this->list()->forStore(0);
        } finally {
            $profiler->setEnabled(false);
        }
        $count = $profiler->getTotalNumQueries();
        $profiler->clear();

        return $count;
    }

    /**
     * @param list<TrackerEditorRowInterface> $rows
     * @return array<string, TrackerEditorRowInterface>
     */
    private function byPattern(array $rows): array
    {
        $byPattern = [];
        foreach ($rows as $row) {
            $byPattern[$row->getPattern()] = $row;
        }

        return $byPattern;
    }

    private function saved(TrackerInterface $tracker): TrackerInterface
    {
        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);

        return $repository->save($tracker);
    }

    private function list(): TrackerEditorListInterface
    {
        $list = $this->objectManager->get(TrackerEditorListInterface::class);
        self::assertInstanceOf(TrackerEditorListInterface::class, $list);

        return $list;
    }

    private function factory(): TrackerFactoryInterface
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);

        return $factory;
    }
}
