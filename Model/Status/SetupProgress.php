<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\SetupProgressInterface;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Psr\Clock\ClockInterface;

/**
 * Keeps the moment setup was first finished as a milestone
 *
 * The installation counts as set up once that moment is kept, once a save has ever switched the banner on, or while
 * the banner is on for some store view, even when the switch was written past the configuration's save.
 */
class SetupProgress implements SetupProgressInterface
{
    /** The milestone of the first finished setup */
    public const FINISHED = 'setup_finished';

    /**
     * @param MilestonesInterface $milestones
     * @param ClockInterface $clock
     * @param SwitchOnMomentsInterface $moments
     * @param BannerLivenessInterface $liveness
     */
    public function __construct(
        private readonly MilestonesInterface $milestones,
        private readonly ClockInterface $clock,
        private readonly SwitchOnMomentsInterface $moments,
        private readonly BannerLivenessInterface $liveness
    ) {
    }

    /**
     * @inheritDoc
     */
    public function markSetupFinished(): void
    {
        if ($this->getSetupFinishedAt() === null) {
            $this->milestones->record(self::FINISHED, $this->clock->now()->getTimestamp());
        }
    }

    /**
     * @inheritDoc
     */
    public function getSetupFinishedAt(): ?int
    {
        return $this->milestones->get(self::FINISHED);
    }

    /**
     * @inheritDoc
     */
    public function isSetUp(): bool
    {
        return $this->getSetupFinishedAt() !== null
            || $this->moments->firstSwitchedOn() !== null
            || $this->liveness->isLive(null);
    }
}
