<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerMatcher;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which declared tracker a name belongs to, against the shared resolution vectors
 */
class TrackerMatcherTest extends TestCase
{
    /**
     * @var TrackerPatternFactoryFake
     */
    private TrackerPatternFactoryFake $patterns;

    /**
     * @var DeclaredTrackerFactoryFake
     */
    private DeclaredTrackerFactoryFake $trackers;

    protected function setUp(): void
    {
        $this->patterns = new TrackerPatternFactoryFake();
        $this->trackers = new DeclaredTrackerFactoryFake();
    }

    /**
     * @param array<mixed> $case
     */
    #[DataProvider('resolutionCases')]
    public function testTheVectorResolutionCase(array $case): void
    {
        $matcher = new TrackerMatcher(Vectors::declared($case, $this->patterns, $this->trackers));
        $expect = Vectors::stringOrNull($case, 'expect');

        $found = $matcher->match(Vectors::string($case, 'name'), StorageKind::from(Vectors::string($case, 'kind')));

        self::assertSame($expect, $found?->getPattern()->getValue());
        if ($found === null) {
            return;
        }
        self::assertSame(Vectors::string($case, 'kind'), $found->getStorageKind()->value);
        $categories = [];
        foreach (Vectors::records($case, 'declared') as $entry) {
            $categories[Vectors::string($entry, 'kind') . ' ' . Vectors::string($entry, 'pattern')] ??=
                Vectors::string($entry, 'category');
        }
        self::assertSame($categories[$found->getStorageKind()->value . ' ' . $expect], $found->getCategoryCode());
    }

    public function testOfTwoTrackersWithTheSameExactPatternTheFirstWins(): void
    {
        $matcher = new TrackerMatcher([
            $this->trackers->create($this->patterns->create('_ga'), StorageKind::Cookie, 'statistics'),
            $this->trackers->create($this->patterns->create('_ga'), StorageKind::Cookie, 'marketing'),
        ]);

        self::assertSame('statistics', $matcher->match('_ga', StorageKind::Cookie)?->getCategoryCode());
    }

    public function testOfTwoTrackersWithTheSameWildcardPatternTheFirstWins(): void
    {
        $matcher = new TrackerMatcher([
            $this->trackers->create($this->patterns->create('_ga_*'), StorageKind::Cookie, 'statistics'),
            $this->trackers->create($this->patterns->create('_ga_*'), StorageKind::Cookie, 'marketing'),
            $this->trackers->create($this->patterns->create('_g*'), StorageKind::Cookie, 'preferences'),
        ]);

        self::assertSame('statistics', $matcher->match('_ga_1', StorageKind::Cookie)?->getCategoryCode());
    }

    public function testTheSameTrackerObjectIsReturned(): void
    {
        $tracker = $this->trackers->create($this->patterns->create('rc::*'), StorageKind::LocalStorage, 'necessary');

        self::assertSame($tracker, (new TrackerMatcher([$tracker]))->match('rc::a', StorageKind::LocalStorage));
    }

    public function testAMatcherOverTwoThousandTrackersAnswersTenThousandLookups(): void
    {
        $declared = [];
        for ($index = 0; $index < 1900; $index++) {
            $declared[] = $this->trackers->create(
                $this->patterns->create(sprintf('exact_%04d', $index)),
                StorageKind::Cookie,
                'statistics'
            );
        }
        for ($index = 0; $index < 100; $index++) {
            $declared[] = $this->trackers->create(
                $this->patterns->create(sprintf('wild_%02d_*', $index)),
                StorageKind::Cookie,
                'marketing'
            );
        }
        $matcher = new TrackerMatcher($declared);

        $answers = ['statistics' => 0, 'marketing' => 0, 'none' => 0];
        $wrong = 0;
        for ($lookup = 0; $lookup < 10000; $lookup++) {
            [$name, $expected] = match ($lookup % 4) {
                0, 1 => [sprintf('exact_%04d', $lookup % 1900), 'exact'],
                2 => [sprintf('wild_%02d_%d', $lookup % 100, $lookup), 'wild'],
                default => [sprintf('unknown_%d', $lookup), 'none'],
            };
            $found = $matcher->match($name, StorageKind::Cookie);
            $answers[$found?->getCategoryCode() ?? 'none']++;
            $pattern = $found?->getPattern()->getValue();
            $wrong += (int) match ($expected) {
                'exact' => $pattern !== $name,
                'wild' => $pattern !== substr($name, 0, 8) . '*',
                default => $pattern !== null,
            };
        }

        self::assertSame(['statistics' => 5000, 'marketing' => 2500, 'none' => 2500], $answers);
        self::assertSame(0, $wrong);
        self::assertNull($matcher->match('exact_0001', StorageKind::LocalStorage));
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function resolutionCases(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('pattern'), 'resolution') as $index => $case) {
            $cases['resolution #' . $index] = [$case];
        }

        return $cases;
    }
}
