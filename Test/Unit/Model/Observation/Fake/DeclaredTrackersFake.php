<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;

/**
 * The declared trackers the test lists; counts how often they are read
 */
class DeclaredTrackersFake implements DeclaredTrackersInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * @param list<DeclaredTrackerInterface> $declared
     */
    public function __construct(public array $declared = [])
    {
    }

    public function all(): array
    {
        ++$this->reads;

        return $this->declared;
    }
}
