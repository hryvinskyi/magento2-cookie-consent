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
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackers;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSources;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSourcesInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\CatalogTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\DeclaredRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackersResultFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourcesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\TrackerRepositoryFake;
use Magento\Framework\Exception\CouldNotSaveException;
use PHPUnit\Framework\TestCase;

/**
 * Adding known trackers: what is not declared yet, in pool order, and declaring what a person chose, one entry at a
 * time, so one refused entry does not stop the others
 */
class KnownTrackersTest extends TestCase
{
    /**
     * @var KnownTrackerFactoryFake
     */
    private KnownTrackerFactoryFake $entries;

    protected function setUp(): void
    {
        $this->entries = new KnownTrackerFactoryFake();
    }

    public function testUndeclaredLeavesOutWhatATrackerOfTheSameKindAndPatternDeclares(): void
    {
        $cookie = $this->entries->entry('form_key');
        $storedElsewhere = $this->entries->entry('mage-cache-storage', StorageKind::LocalStorage);
        $sameNameOtherKind = $this->entries->entry('store', StorageKind::LocalStorage);
        $caseDiffers = $this->entries->entry('Store');
        $rows = new DeclaredRowsFake([
            $this->row('form_key', 'cookie', 'statistics'),
            $this->row('store', 'cookie'),
            $this->row('mage-cache-storage', 'local_storage'),
        ]);

        $undeclared = $this->useCase(
            new KnownTrackerSourcesFake([$cookie, $storedElsewhere, $sameNameOtherKind, $caseDiffers]),
            $rows
        )->undeclared();

        self::assertSame([$sameNameOtherKind, $caseDiffers], $undeclared);
        self::assertSame(1, $rows->reads, 'What is declared is read once.');
    }

    public function testUndeclaredKeepsThePoolOrderAndSkipsAFailingCatalogue(): void
    {
        $logger = new LoggerFake();
        $pool = new KnownTrackerSources(new CategoryCodeGrammar(), $logger, [
            'first' => new KnownTrackerSourceFake('first', [
                $this->entries->entry('b'),
                $this->entries->entry('a'),
            ]),
            'broken' => new KnownTrackerSourceFake('broken', [], new \RuntimeException('down')),
            'last' => new KnownTrackerSourceFake('last', [$this->entries->entry('c'), $this->entries->entry('d')]),
        ]);

        $undeclared = $this->useCase($pool, new DeclaredRowsFake([$this->row('a', 'cookie')]))->undeclared();

        self::assertSame(['b', 'c', 'd'], array_map(
            static fn (KnownTrackerInterface $entry): string => $entry->getPattern(),
            $undeclared
        ));
        self::assertCount(1, $logger->records);
        self::assertSame('broken', $logger->records[0]['context']['source']);
    }

    public function testDeclareTakesEachEntryAsAReviewedTrackerFromACatalogue(): void
    {
        $entry = $this->entries->create(
            'form_key',
            StorageKind::Cookie,
            'necessary',
            'Magento',
            'https://shop.example/privacy',
            'Protects forms against forged requests.',
            '1 day',
            true
        );
        $repository = new TrackerRepositoryFake();

        $result = $this->useCase(repository: $repository)->declare([$entry]);

        self::assertSame([$entry], $result->getDeclared());
        self::assertSame([], $result->getSkipped());
        self::assertNull($result->getReason($entry));
        self::assertCount(1, $repository->saved);
        $tracker = $repository->saved[0];
        self::assertSame('form_key', $tracker->getPattern());
        self::assertSame(StorageKind::Cookie, $tracker->getStorageKind());
        self::assertSame('necessary', $tracker->getCategoryCode());
        self::assertSame('Magento', $tracker->getProvider());
        self::assertSame('https://shop.example/privacy', $tracker->getProviderUrl());
        self::assertSame('Protects forms against forged requests.', $tracker->getPurposePhrase());
        self::assertSame('1 day', $tracker->getRetentionPhrase());
        self::assertTrue($tracker->isRequired());
        self::assertSame(TrackerInterface::ORIGIN_CATALOG, $tracker->getOrigin());
        self::assertTrue($tracker->isReviewed(), 'A person chose it.');
        self::assertNull($tracker->getConfidence());
        self::assertSame([], $tracker->getTexts());
    }

    public function testDeclareReportsARefusedEntryWithItsReasonAndStillDeclaresTheRest(): void
    {
        $first = $this->entries->entry('first');
        $taken = $this->entries->entry('taken');
        $orphan = $this->entries->entry('orphan');
        $last = $this->entries->entry('last');
        $repository = new TrackerRepositoryFake([
            'taken' => TrackerRuleReason::PatternTaken,
            'orphan' => TrackerRuleReason::CategoryUnknown,
        ]);

        $result = $this->useCase(repository: $repository)->declare([$first, $taken, $orphan, $last]);

        self::assertSame([$first, $last], $result->getDeclared());
        self::assertSame([$taken, $orphan], $result->getSkipped());
        self::assertSame(TrackerRuleReason::PatternTaken, $result->getReason($taken));
        self::assertSame(TrackerRuleReason::CategoryUnknown, $result->getReason($orphan));
        self::assertSame(['first', 'last'], array_map(
            static fn (TrackerInterface $tracker): string => $tracker->getPattern(),
            $repository->saved
        ));
    }

    public function testDeclaringNothingDeclaresNothing(): void
    {
        $repository = new TrackerRepositoryFake();

        $result = $this->useCase(repository: $repository)->declare([]);

        self::assertSame([], $result->getDeclared());
        self::assertSame([], $result->getSkipped());
        self::assertSame([], $repository->saved);
    }

    public function testAStorageFailureStopsTheCallAndKeepsWhatWasDeclaredBefore(): void
    {
        $repository = new TrackerRepositoryFake([], ['broken']);

        try {
            $this->useCase(repository: $repository)->declare([
                $this->entries->entry('before'),
                $this->entries->entry('broken'),
                $this->entries->entry('after'),
            ]);
        } catch (CouldNotSaveException) {
            self::assertCount(1, $repository->saved);
            self::assertSame('before', $repository->saved[0]->getPattern());

            return;
        }

        self::fail('A storage failure was swallowed.');
    }

    private function useCase(
        ?KnownTrackerSourcesInterface $sources = null,
        ?DeclaredRowsFake $rows = null,
        ?TrackerRepositoryFake $repository = null
    ): KnownTrackers {
        return new KnownTrackers(
            $sources ?? new KnownTrackerSourcesFake(),
            $rows ?? new DeclaredRowsFake(),
            new CatalogTrackerFactoryFake(),
            $repository ?? new TrackerRepositoryFake(),
            new KnownTrackersResultFactoryFake()
        );
    }

    /**
     * @return array{pattern: string, storage_kind: string, category_code: string, is_required: bool}
     */
    private function row(string $pattern, string $kind, string $categoryCode = 'necessary'): array
    {
        return [
            'pattern' => $pattern,
            'storage_kind' => $kind,
            'category_code' => $categoryCode,
            'is_required' => false,
        ];
    }
}
