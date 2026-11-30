<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;

/**
 * A split, refused unless its parts add up to its total, its shares are percents and "No choice" fits its basis
 */
class ChoiceSplit implements ChoiceSplitInterface
{
    /**
     * @param ChoiceBasis $basis
     * @param int $total
     * @param int $acceptAll
     * @param int $custom
     * @param int $rejectAll
     * @param int $noChoice
     * @param int $acceptAllShare
     * @param int $customShare
     * @param int $rejectAllShare
     * @param int $noChoiceShare
     * @param int $privacySignal
     * @param int $privacySignalShare
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly ChoiceBasis $basis,
        private readonly int $total,
        private readonly int $acceptAll,
        private readonly int $custom,
        private readonly int $rejectAll,
        private readonly int $noChoice,
        private readonly int $acceptAllShare,
        private readonly int $customShare,
        private readonly int $rejectAllShare,
        private readonly int $noChoiceShare,
        private readonly int $privacySignal,
        private readonly int $privacySignalShare
    ) {
        if (min($total, $acceptAll, $custom, $rejectAll, $noChoice, $privacySignal) < 0) {
            throw new \InvalidArgumentException('A count of choices cannot be negative.');
        }
        if ($acceptAll + $custom + $rejectAll + $noChoice !== $total) {
            throw new \InvalidArgumentException('The parts of a choice split must add up to its total.');
        }
        if ($basis === ChoiceBasis::Decisions && $noChoice !== 0) {
            throw new \InvalidArgumentException('A split counted against decisions has no "No choice".');
        }
        $shares = [$acceptAllShare, $customShare, $rejectAllShare, $noChoiceShare, $privacySignalShare];
        if (min($shares) < 0 || max($shares) > ChoiceShares::WHOLE) {
            throw new \InvalidArgumentException('A share of choices is a whole percent from 0 to 100.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getBasis(): ChoiceBasis
    {
        return $this->basis;
    }

    /**
     * @inheritDoc
     */
    public function getTotal(): int
    {
        return $this->total;
    }

    /**
     * @inheritDoc
     */
    public function getAcceptAll(): int
    {
        return $this->acceptAll;
    }

    /**
     * @inheritDoc
     */
    public function getCustom(): int
    {
        return $this->custom;
    }

    /**
     * @inheritDoc
     */
    public function getRejectAll(): int
    {
        return $this->rejectAll;
    }

    /**
     * @inheritDoc
     */
    public function getNoChoice(): int
    {
        return $this->noChoice;
    }

    /**
     * @inheritDoc
     */
    public function getAcceptAllShare(): int
    {
        return $this->acceptAllShare;
    }

    /**
     * @inheritDoc
     */
    public function getCustomShare(): int
    {
        return $this->customShare;
    }

    /**
     * @inheritDoc
     */
    public function getRejectAllShare(): int
    {
        return $this->rejectAllShare;
    }

    /**
     * @inheritDoc
     */
    public function getNoChoiceShare(): int
    {
        return $this->noChoiceShare;
    }

    /**
     * @inheritDoc
     */
    public function getPrivacySignal(): int
    {
        return $this->privacySignal;
    }

    /**
     * @inheritDoc
     */
    public function getPrivacySignalShare(): int
    {
        return $this->privacySignalShare;
    }

    /**
     * @inheritDoc
     */
    public function hasNumbers(): bool
    {
        return $this->total > 0;
    }
}
