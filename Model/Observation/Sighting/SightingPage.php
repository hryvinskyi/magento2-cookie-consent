<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;

/**
 * A page an observed name was reported on, as the counters hold it
 */
class SightingPage implements SightingPageInterface
{
    /**
     * @param string $path
     * @param int $sightings
     * @param string $lastSeenOn
     */
    public function __construct(
        private readonly string $path,
        private readonly int $sightings,
        private readonly string $lastSeenOn
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @inheritDoc
     */
    public function getSightings(): int
    {
        return $this->sightings;
    }

    /**
     * @inheritDoc
     */
    public function getLastSeenOn(): string
    {
        return $this->lastSeenOn;
    }
}
