<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;

/**
 * The stored trackers as given, counting how often they are read; a failure given is thrown instead
 */
class DeclaredTrackersFake implements DeclaredTrackersInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<DeclaredTrackerInterface> $trackers
     * @param \Throwable|null $failure thrown instead of answering
     */
    public function __construct(public array $trackers = [], public ?\Throwable $failure = null)
    {
    }

    public function all(): array
    {
        ++$this->reads;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->trackers;
    }
}
