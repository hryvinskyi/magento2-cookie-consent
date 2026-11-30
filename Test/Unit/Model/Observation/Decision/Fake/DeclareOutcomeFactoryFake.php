<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcome;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcomeFactoryInterface;

/**
 * Builds the real outcome, as the container's factory would
 */
class DeclareOutcomeFactoryFake implements DeclareOutcomeFactoryInterface
{
    public function declared(
        DeclareResult $result,
        int $observationId,
        string $name,
        int $trackerId,
        string $trackerPattern,
        string $categoryCode
    ): DeclareOutcomeInterface {
        return new DeclareOutcome(
            $result,
            $observationId,
            $name,
            '',
            $trackerPattern,
            $categoryCode,
            HoldBackResult::None,
            '',
            '',
            '',
            false,
            $trackerId
        );
    }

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
    ): DeclareOutcomeInterface {
        return new DeclareOutcome(
            DeclareResult::Declared,
            $observationId,
            $name,
            '',
            $trackerPattern,
            $categoryCode,
            $holdBack,
            $ruleHost,
            $ruleLabel,
            $ruleCategoryCode,
            $ruleActive,
            $trackerId,
            $ruleId
        );
    }

    public function refused(
        DeclareResult $result,
        int $observationId,
        string $name,
        string $detail = ''
    ): DeclareOutcomeInterface {
        $none = HoldBackResult::None;

        return new DeclareOutcome($result, $observationId, $name, $detail, '', '', $none, '', '', '', false);
    }
}
