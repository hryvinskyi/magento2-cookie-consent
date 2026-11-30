<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTracker;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;
use PHPUnit\Framework\TestCase;

/**
 * A declared tracker keeps what it was given and refuses a category code outside the grammar
 */
class DeclaredTrackerTest extends TestCase
{
    public function testItKeepsWhatItWasGiven(): void
    {
        $pattern = new TrackerPattern('form_key');
        $tracker = new DeclaredTracker(new CategoryCodeGrammar(), $pattern, StorageKind::Cookie, 'necessary', true);

        self::assertSame($pattern, $tracker->getPattern());
        self::assertSame(StorageKind::Cookie, $tracker->getStorageKind());
        self::assertSame('necessary', $tracker->getCategoryCode());
        self::assertTrue($tracker->isRequired());
    }

    public function testATrackerIsNotRequiredUnlessSaid(): void
    {
        $tracker = new DeclaredTracker(
            new CategoryCodeGrammar(),
            new TrackerPattern('_ga'),
            StorageKind::LocalStorage,
            'statistics'
        );

        self::assertFalse($tracker->isRequired());
    }

    public function testACategoryCodeOutsideTheGrammarIsRefused(): void
    {
        try {
            new DeclaredTracker(new CategoryCodeGrammar(), new TrackerPattern('_ga'), StorageKind::Pixel, 'Statistics');
        } catch (InvalidPatternException $exception) {
            self::assertSame(InvalidPatternReason::CategoryCode, $exception->getReason());
            return;
        }

        self::fail('The tracker was not refused.');
    }
}
