<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit\Data;

use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;

/**
 * What one stored rule held back over a period, as the rules' activity reads it
 */
class RuleActivity implements RuleActivityInterface
{
    /**
     * @param int $ruleId
     * @param int $heldBack
     * @param float $share
     * @param ShareBasis $shareBasis
     * @param list<SeenAddressInterface> $recent
     * @param bool $stale
     * @param string|null $likelyReplacement
     */
    public function __construct(
        private readonly int $ruleId,
        private readonly int $heldBack,
        private readonly float $share,
        private readonly ShareBasis $shareBasis,
        private readonly array $recent,
        private readonly bool $stale,
        private readonly ?string $likelyReplacement = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getRuleId(): int
    {
        return $this->ruleId;
    }

    /**
     * @inheritDoc
     */
    public function getHeldBack(): int
    {
        return $this->heldBack;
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
    public function getRecent(): array
    {
        return $this->recent;
    }

    /**
     * @inheritDoc
     */
    public function isStale(): bool
    {
        return $this->stale;
    }

    /**
     * @inheritDoc
     */
    public function getLikelyReplacement(): ?string
    {
        return $this->likelyReplacement;
    }
}
