<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Model\Tracker\VisibleChange;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A save is an edit only when it changes something a visitor reads: each field, and any store view's text
 */
class VisibleChangeTest extends TestCase
{
    /**
     * @return array<string, array{0: \Closure(TrackerFake): void}>
     */
    public static function visibleEdits(): array
    {
        return [
            'the pattern' => [static function (TrackerFake $tracker): void {
                $tracker->setPattern('_other');
            }],
            'the category' => [static function (TrackerFake $tracker): void {
                $tracker->setCategoryCode('marketing');
            }],
            'the provider' => [static function (TrackerFake $tracker): void {
                $tracker->setProvider('Someone else', 'https://shop.example/privacy');
            }],
            'the provider link' => [static function (TrackerFake $tracker): void {
                $tracker->setProvider('Shop', 'https://shop.example/other');
            }],
            'the purpose phrase' => [static function (TrackerFake $tracker): void {
                $tracker->purposePhrase = 'Another phrase';
            }],
            'the retention phrase' => [static function (TrackerFake $tracker): void {
                $tracker->retentionPhrase = '2 years';
            }],
            'a default purpose changed' => [static function (TrackerFake $tracker): void {
                $tracker->setText(0, 'Counts visits again', '1 year');
            }],
            'a default retention changed' => [static function (TrackerFake $tracker): void {
                $tracker->setText(0, 'Counts visits', '2 years');
            }],
            'a store text added' => [static function (TrackerFake $tracker): void {
                $tracker->setText(3, 'Zählt Besuche', '');
            }],
            'a store text changed' => [static function (TrackerFake $tracker): void {
                $tracker->setText(2, 'Compte les visites encore', '1 an');
            }],
            'a store text removed' => [static function (TrackerFake $tracker): void {
                $tracker->removeText(2);
            }],
            'the default text removed' => [static function (TrackerFake $tracker): void {
                $tracker->removeText(0);
            }],
        ];
    }

    /**
     * @param \Closure(TrackerFake): void $edit
     */
    #[DataProvider('visibleEdits')]
    public function testAChangeAVisitorReadsIsAnEdit(\Closure $edit): void
    {
        $saved = $this->tracker();
        $edit($saved);

        self::assertTrue((new VisibleChange())->isEdit($this->tracker(), $saved));
    }

    public function testMarkingATrackerReviewedAloneIsNotAnEdit(): void
    {
        $stored = $this->tracker();
        $stored->reviewed = false;
        $saved = $this->tracker()->markReviewed();

        self::assertFalse((new VisibleChange())->isEdit($stored, $saved));
    }

    public function testTheSameTrackerIsNotAnEditWhateverTheOrderItsTextsWereSetIn(): void
    {
        $saved = new TrackerFake('_ga', categoryCode: 'statistics', purposePhrase: 'Counts visits');
        $saved->setProvider('Shop', 'https://shop.example/privacy');
        $saved->retentionPhrase = '1 year';
        $saved->setText(2, 'Compte les visites', '1 an')->setText(0, 'Counts visits', '1 year');

        self::assertFalse((new VisibleChange())->isEdit($this->tracker(), $saved));
    }

    private function tracker(): TrackerFake
    {
        $tracker = new TrackerFake('_ga', categoryCode: 'statistics');
        $tracker->setProvider('Shop', 'https://shop.example/privacy');
        $tracker->purposePhrase = 'Counts visits';
        $tracker->retentionPhrase = '1 year';
        $tracker->setText(0, 'Counts visits', '1 year')->setText(2, 'Compte les visites', '1 an');

        return $tracker;
    }
}
