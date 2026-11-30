<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;

/**
 * A host that set waiting names without consent, as the flags grouped it
 */
class FlaggedHost implements FlaggedHostInterface
{
    /**
     * @param string $host
     * @param list<string> $names
     * @param ObservationState $flag
     * @param int $sightings
     * @param float $share
     * @param ShareBasis $shareBasis
     */
    public function __construct(
        private readonly string $host,
        private readonly array $names,
        private readonly ObservationState $flag,
        private readonly int $sightings,
        private readonly float $share,
        private readonly ShareBasis $shareBasis
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getHost(): string
    {
        return $this->host;
    }

    /**
     * @inheritDoc
     */
    public function getNames(): array
    {
        return $this->names;
    }

    /**
     * @inheritDoc
     */
    public function getFlag(): ObservationState
    {
        return $this->flag;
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
    public function getShare(): float
    {
        return $this->share;
    }

    /**
     * @inheritDoc
     */
    public function getShareBasis(): ShareBasis
    {
        return $this->shareBasis;
    }
}
