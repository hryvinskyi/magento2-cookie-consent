<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;

/**
 * The declared trackers as the patterns the test lists, every one a cookie of the statistics category; counts how
 * often they are read
 */
class DeclaredTrackersStub implements DeclaredTrackersInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<string> $patterns
     */
    public function __construct(public array $patterns = [])
    {
    }

    public function all(): array
    {
        ++$this->reads;
        $factory = new DeclaredTrackerFactoryFake();
        $patterns = new TrackerPatternFactoryFake();

        $declared = [];
        foreach ($this->patterns as $pattern) {
            $declared[] = $factory->create($patterns->create($pattern), StorageKind::Cookie, 'statistics');
        }

        return $declared;
    }
}
