<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\KnownTrackerKeys;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\TrackerEdits;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The trackers item's body becomes the moves of declared trackers by id, the known entries by key and the
 * classifications of waiting names by id, each in the order sent; a list left out is empty, and anything else of
 * another shape refuses the whole body. A known entry's key is its storage kind and pattern, read back the same way.
 */
class TrackerEditsTest extends TestCase
{
    public function testTheBodyBecomesTheThreeKindsOfChange(): void
    {
        $edits = (new TrackerEdits())->edits([
            'declared' => [['id' => 7, 'category' => 'marketing'], ['id' => 1, 'category' => 'statistics']],
            'known' => ['cookie:_track_ses'],
            'classify' => [
                ['id' => 32, 'category' => 'statistics', 'purpose' => 'Groups visitors.', 'provider' => 'Sample Tests',
                    'keptFor' => 'Until cleared'],
                ['id' => 31, 'category' => 'preferences', 'purpose' => 'Keeps a chat open.'],
            ],
        ]);

        self::assertSame(
            [
                'declared' => [['id' => 7, 'category' => 'marketing'], ['id' => 1, 'category' => 'statistics']],
                'known' => ['cookie:_track_ses'],
                'classify' => [
                    ['id' => 32, 'category' => 'statistics', 'purpose' => 'Groups visitors.',
                        'provider' => 'Sample Tests', 'keptFor' => 'Until cleared'],
                    ['id' => 31, 'category' => 'preferences', 'purpose' => 'Keeps a chat open.', 'provider' => '',
                        'keptFor' => ''],
                ],
            ],
            $edits
        );
    }

    public function testListsLeftOutAreEmpty(): void
    {
        self::assertSame(
            ['declared' => [], 'known' => [], 'classify' => []],
            (new TrackerEdits())->edits([])
        );
    }

    /**
     * @param array<mixed> $body
     */
    #[DataProvider('bodiesOfAnotherShape')]
    public function testABodyOfAnotherShapeIsRefused(array $body): void
    {
        try {
            (new TrackerEdits())->edits($body);
            self::fail('The body was taken.');
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame(InvalidWizardRequestException::REASON_BODY, $refusal->getReason());
        }
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function bodiesOfAnotherShape(): array
    {
        return [
            'declared is no list' => [['declared' => ['a' => ['id' => 1, 'category' => 'x']]]],
            'a move without an id' => [['declared' => [['category' => 'marketing']]]],
            'a move with an id of zero' => [['declared' => [['id' => 0, 'category' => 'marketing']]]],
            'a move without a category' => [['declared' => [['id' => 7]]]],
            'a key that is no text' => [['known' => [7]]],
            'an empty key' => [['known' => ['']]],
            'a classification without a purpose' => [['classify' => [['id' => 31, 'category' => 'preferences']]]],
            'a provider that is no text' => [
                ['classify' => [['id' => 31, 'category' => 'x', 'purpose' => 'y', 'provider' => 5]]],
            ],
        ];
    }

    public function testAKnownEntryIsNamedTheSameWayEveryTime(): void
    {
        $keys = new KnownTrackerKeys();
        $entry = new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            '_track_ses',
            StorageKind::LocalStorage,
            'statistics',
            'Sample Analytics',
            '',
            'Keeps the state of a visit.',
            '1 day',
            false
        );

        self::assertSame('local_storage:_track_ses', $keys->keyOf($entry));
        self::assertSame($keys->keyOf($entry), $keys->keyOf($entry));
        self::assertSame(
            ['kind' => StorageKind::LocalStorage, 'pattern' => '_track_ses'],
            $keys->parse($keys->keyOf($entry))
        );
        self::assertNull($keys->parse('vault:_track_ses'));
        self::assertNull($keys->parse('cookie:'));
        self::assertNull($keys->parse('_track_ses'));
    }
}
