<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit\Data;

use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;

/**
 * An address a stored rule held back, as the hit counters keep it
 */
class SeenAddress implements SeenAddressInterface
{
    /**
     * @param string $address
     * @param list<string> $paths
     * @param int $morePaths
     * @param int $sightings
     * @param string $lastSeenOn
     */
    public function __construct(
        private readonly string $address,
        private readonly array $paths,
        private readonly int $morePaths,
        private readonly int $sightings,
        private readonly string $lastSeenOn
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAddress(): string
    {
        return $this->address;
    }

    /**
     * @inheritDoc
     */
    public function getPaths(): array
    {
        return $this->paths;
    }

    /**
     * @inheritDoc
     */
    public function getMorePaths(): int
    {
        return $this->morePaths;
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
