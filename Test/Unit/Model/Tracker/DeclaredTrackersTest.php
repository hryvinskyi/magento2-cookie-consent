<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackers;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerMatcher;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * Every stored row becomes a declared tracker in one read, and a row only a hand edit could produce is left out
 */
class DeclaredTrackersTest extends TestCase
{
    public function testEveryRowBecomesADeclaredTrackerInTheStoredOrder(): void
    {
        $rows = new TrackerRowsFake([
            ['pattern' => '_ga*', 'storage_kind' => 'cookie', 'category_code' => 'statistics', 'is_required' => false],
            [
                'pattern' => 'form_key',
                'storage_kind' => 'cookie',
                'category_code' => 'necessary',
                'is_required' => true,
            ],
            [
                'pattern' => 'mage-cache-storage',
                'storage_kind' => 'local_storage',
                'category_code' => 'necessary',
                'is_required' => false,
            ],
        ]);

        $declared = $this->declared($rows)->all();

        self::assertSame(1, $rows->reads);
        self::assertSame(
            [
                ['_ga*', 'cookie', 'statistics', false],
                ['form_key', 'cookie', 'necessary', true],
                ['mage-cache-storage', 'local_storage', 'necessary', false],
            ],
            array_map(
                static fn (DeclaredTrackerInterface $tracker): array => [
                    $tracker->getPattern()->getValue(),
                    $tracker->getStorageKind()->value,
                    $tracker->getCategoryCode(),
                    $tracker->isRequired(),
                ],
                $declared
            )
        );
    }

    public function testAMatcherBuiltFromThemResolvesANameToItsTracker(): void
    {
        $declared = $this->declared(new TrackerRowsFake([
            ['pattern' => '_ga*', 'storage_kind' => 'cookie', 'category_code' => 'statistics', 'is_required' => false],
            ['pattern' => '_ga_*', 'storage_kind' => 'cookie', 'category_code' => 'marketing', 'is_required' => false],
        ]))->all();

        $match = (new TrackerMatcher($declared))->match('_ga_ABC', StorageKind::Cookie);

        self::assertNotNull($match);
        self::assertSame('marketing', $match->getCategoryCode());
    }

    public function testARowOnlyAHandEditCouldProduceIsLeftOut(): void
    {
        $declared = $this->declared(new TrackerRowsFake([
            ['pattern' => 'a;b', 'storage_kind' => 'cookie', 'category_code' => 'statistics', 'is_required' => false],
            ['pattern' => '_ok', 'storage_kind' => 'flash', 'category_code' => 'statistics', 'is_required' => false],
            ['pattern' => '_ok', 'storage_kind' => 'cookie', 'category_code' => 'Stats', 'is_required' => false],
            ['pattern' => '_kept', 'storage_kind' => 'pixel', 'category_code' => 'marketing', 'is_required' => false],
        ]))->all();

        self::assertCount(1, $declared);
        self::assertSame('_kept', $declared[0]->getPattern()->getValue());
        self::assertSame(StorageKind::Pixel, $declared[0]->getStorageKind());
    }

    public function testNoRowsDeclareNothing(): void
    {
        self::assertSame([], $this->declared(new TrackerRowsFake())->all());
    }

    private function declared(TrackerRowsFake $rows): DeclaredTrackers
    {
        return new DeclaredTrackers($rows, new TrackerPatternFactoryFake(), new DeclaredTrackerFactoryFake());
    }
}
