<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSourcesInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Suggestion\KnownProviders;
use Hryvinskyi\CookieConsent\Model\Suggestion\ReviewedProviderRowsInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The known providers are the catalogues' and the reviewed trackers', each once, a numeric name kept as text
 */
class KnownProvidersTest extends TestCase
{
    public function testTheCataloguesThenTheReviewedTrackersEachOnceAndNoneEmpty(): void
    {
        $catalogue = new class ([
            $this->entry('_a', 'Platform'),
            $this->entry('_b', 'Second Co'),
            $this->entry('_c', 'Platform'),
        ]) implements KnownTrackerSourcesInterface {
            /**
             * @param list<KnownTrackerInterface> $entries
             */
            public function __construct(private readonly array $entries)
            {
            }

            public function entries(): array
            {
                return $this->entries;
            }
        };
        $reviewed = new class implements ReviewedProviderRowsInterface {
            public function reviewedProviders(): array
            {
                return ['Analytics Co', 'Platform', '123'];
            }
        };

        self::assertSame(
            ['Platform', 'Second Co', 'Analytics Co', '123'],
            (new KnownProviders($catalogue, $reviewed))->all()
        );
    }

    private function entry(string $pattern, string $provider): KnownTrackerInterface
    {
        return new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $pattern,
            StorageKind::Cookie,
            'statistics',
            $provider,
            '',
            'Counts.',
            '1 day',
            false
        );
    }
}
