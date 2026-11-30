<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcomeFactoryInterface;

/**
 * Delegates to the generated factory of the declaration outcome contract
 *
 * An absent id is left out of the arguments rather than passed as null, so the outcome's own default applies
 * whichever object manager builds it.
 */
class DeclareOutcomeFactoryAdapter implements DeclareOutcomeFactoryInterface
{
    /**
     * @param DeclareOutcomeInterfaceFactory $generated
     */
    public function __construct(private readonly DeclareOutcomeInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function declared(
        DeclareResult $result,
        int $observationId,
        string $name,
        int $trackerId,
        string $trackerPattern,
        string $categoryCode
    ): DeclareOutcomeInterface {
        return $this->generated->create([
            'result' => $result,
            'observationId' => $observationId,
            'name' => $name,
            'refusalDetail' => '',
            'trackerPattern' => $trackerPattern,
            'categoryCode' => $categoryCode,
            'holdBack' => HoldBackResult::None,
            'ruleHost' => '',
            'ruleLabel' => '',
            'ruleCategoryCode' => '',
            'ruleActive' => false,
            'trackerId' => $trackerId,
        ]);
    }

    /**
     * @inheritDoc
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
    ): DeclareOutcomeInterface {
        return $this->generated->create([
            'result' => DeclareResult::Declared,
            'observationId' => $observationId,
            'name' => $name,
            'refusalDetail' => '',
            'trackerPattern' => $trackerPattern,
            'categoryCode' => $categoryCode,
            'holdBack' => $holdBack,
            'ruleHost' => $ruleHost,
            'ruleLabel' => $ruleLabel,
            'ruleCategoryCode' => $ruleCategoryCode,
            'ruleActive' => $ruleActive,
            'trackerId' => $trackerId,
            'ruleId' => $ruleId,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function refused(
        DeclareResult $result,
        int $observationId,
        string $name,
        string $detail = ''
    ): DeclareOutcomeInterface {
        return $this->generated->create([
            'result' => $result,
            'observationId' => $observationId,
            'name' => $name,
            'refusalDetail' => $detail,
            'trackerPattern' => '',
            'categoryCode' => '',
            'holdBack' => HoldBackResult::None,
            'ruleHost' => '',
            'ruleLabel' => '',
            'ruleCategoryCode' => '',
            'ruleActive' => false,
        ]);
    }
}
