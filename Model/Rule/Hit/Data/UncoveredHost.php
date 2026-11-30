<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit\Data;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;

/**
 * A host no active rule covers, as the uncovered hosts read it
 */
class UncoveredHost implements UncoveredHostInterface
{
    /**
     * @param string $host
     * @param list<string> $names
     * @param ObservationState $flag
     * @param float $share
     * @param ShareBasis $shareBasis
     * @param string $suggestedName
     * @param string|null $suggestedCategory
     */
    public function __construct(
        private readonly string $host,
        private readonly array $names,
        private readonly ObservationState $flag,
        private readonly float $share,
        private readonly ShareBasis $shareBasis,
        private readonly string $suggestedName,
        private readonly ?string $suggestedCategory = null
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

    /**
     * @inheritDoc
     */
    public function getSuggestedName(): string
    {
        return $this->suggestedName;
    }

    /**
     * @inheritDoc
     */
    public function getSuggestedCategory(): ?string
    {
        return $this->suggestedCategory;
    }
}
