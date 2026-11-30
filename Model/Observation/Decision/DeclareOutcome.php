<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;

/**
 * How a declaration of one observation ended, refused at construction when its parts contradict each other
 *
 * A tracker id is given exactly when a tracker gives the name; a rule id exactly when something holds the host back,
 * which only a declared observation can have.
 */
class DeclareOutcome implements DeclareOutcomeInterface
{
    private const DECLARED = [DeclareResult::Declared, DeclareResult::AlreadyDeclared];

    /**
     * @param DeclareResult $result
     * @param int $observationId
     * @param string $name
     * @param string $refusalDetail
     * @param string $trackerPattern
     * @param string $categoryCode
     * @param HoldBackResult $holdBack
     * @param string $ruleHost
     * @param string $ruleLabel
     * @param string $ruleCategoryCode
     * @param bool $ruleActive
     * @param int|null $trackerId
     * @param int|null $ruleId
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly DeclareResult $result,
        private readonly int $observationId,
        private readonly string $name,
        private readonly string $refusalDetail,
        private readonly string $trackerPattern,
        private readonly string $categoryCode,
        private readonly HoldBackResult $holdBack,
        private readonly string $ruleHost,
        private readonly string $ruleLabel,
        private readonly string $ruleCategoryCode,
        private readonly bool $ruleActive,
        private readonly ?int $trackerId = null,
        private readonly ?int $ruleId = null
    ) {
        if (in_array($result, self::DECLARED, true) !== ($trackerId !== null)) {
            throw new \InvalidArgumentException('A declaration names a tracker exactly when a tracker gives the name.');
        }
        if (($holdBack !== HoldBackResult::None) !== ($ruleId !== null) || ($ruleId !== null && $trackerId === null)) {
            throw new \InvalidArgumentException('A declaration names a rule exactly when one holds the host back.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getResult(): DeclareResult
    {
        return $this->result;
    }

    /**
     * @inheritDoc
     */
    public function isDeclared(): bool
    {
        return in_array($this->result, self::DECLARED, true);
    }

    /**
     * @inheritDoc
     */
    public function getObservationId(): int
    {
        return $this->observationId;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getRefusalDetail(): string
    {
        return $this->refusalDetail;
    }

    /**
     * @inheritDoc
     */
    public function getTrackerId(): ?int
    {
        return $this->trackerId;
    }

    /**
     * @inheritDoc
     */
    public function getTrackerPattern(): string
    {
        return $this->trackerPattern;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * @inheritDoc
     */
    public function getHoldBack(): HoldBackResult
    {
        return $this->holdBack;
    }

    /**
     * @inheritDoc
     */
    public function getRuleId(): ?int
    {
        return $this->ruleId;
    }

    /**
     * @inheritDoc
     */
    public function getRuleHost(): string
    {
        return $this->ruleHost;
    }

    /**
     * @inheritDoc
     */
    public function getRuleLabel(): string
    {
        return $this->ruleLabel;
    }

    /**
     * @inheritDoc
     */
    public function getRuleCategoryCode(): string
    {
        return $this->ruleCategoryCode;
    }

    /**
     * @inheritDoc
     */
    public function isRuleActive(): bool
    {
        return $this->ruleActive;
    }
}
