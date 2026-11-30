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
 * Creates the outcomes of declarations, one method for each way a declaration ends
 */
interface DeclareOutcomeFactoryInterface
{
    /**
     * A tracker gives the name, and nothing holds back its host
     *
     * @param DeclareResult $result DeclareResult::Declared or DeclareResult::AlreadyDeclared
     * @param int $observationId
     * @param string $name
     * @param int $trackerId
     * @param string $trackerPattern
     * @param string $categoryCode
     * @return DeclareOutcomeInterface
     */
    public function declared(
        DeclareResult $result,
        int $observationId,
        string $name,
        int $trackerId,
        string $trackerPattern,
        string $categoryCode
    ): DeclareOutcomeInterface;

    /**
     * The tracker was created, and a rule holds back the host that wrote the name
     *
     * @param int $observationId
     * @param string $name
     * @param int $trackerId
     * @param string $trackerPattern
     * @param string $categoryCode
     * @param HoldBackResult $holdBack HoldBackResult::Created or HoldBackResult::Existing
     * @param int $ruleId
     * @param string $ruleHost
     * @param string $ruleLabel
     * @param string $ruleCategoryCode
     * @param bool $ruleActive
     * @return DeclareOutcomeInterface
     */
    public function heldBack(
        int $observationId,
        string $name,
        int $trackerId,
        string $trackerPattern,
        string $categoryCode,
        HoldBackResult $holdBack,
        int $ruleId,
        string $ruleHost,
        string $ruleLabel,
        string $ruleCategoryCode,
        bool $ruleActive
    ): DeclareOutcomeInterface;

    /**
     * Nothing was declared
     *
     * @param DeclareResult $result any refusal
     * @param int $observationId
     * @param string $name empty when the observation is gone
     * @param string $detail the reason of the tracker or rule refusal; empty otherwise
     * @return DeclareOutcomeInterface
     */
    public function refused(
        DeclareResult $result,
        int $observationId,
        string $name,
        string $detail = ''
    ): DeclareOutcomeInterface;
}
