<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcherInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTracker;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerMatcher;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;

/**
 * The real matcher over the trackers a test declares — each a pattern, a storage kind, a category and whether the
 * platform needs it — or the failure building it meets, and how often it was asked
 */
class DeclaredMatcherFake implements DeclaredMatcherInterface
{
    /**
     * How often the matcher was asked for
     *
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<array{0: string, 1: StorageKind, 2: string, 3?: bool}> $trackers
     * @param \Throwable|null $failure
     */
    public function __construct(public array $trackers = [], public ?\Throwable $failure = null)
    {
    }

    public function matcher(): TrackerMatcherInterface
    {
        ++$this->reads;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        $declared = [];
        foreach ($this->trackers as $tracker) {
            $declared[] = new DeclaredTracker(
                new CategoryCodeGrammar(),
                new TrackerPattern($tracker[0]),
                $tracker[1],
                $tracker[2],
                $tracker[3] ?? false
            );
        }

        return new TrackerMatcher($declared);
    }
}
