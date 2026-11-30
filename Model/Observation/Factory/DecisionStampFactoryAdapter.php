<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Factory;

use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStampFactory;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStampFactoryInterface;

/**
 * Delegates to the generated factory of the decision stamp
 */
class DecisionStampFactoryAdapter implements DecisionStampFactoryInterface
{
    /**
     * @param DecisionStampFactory $generated
     */
    public function __construct(private readonly DecisionStampFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $actor, int $decidedAt): DecisionStamp
    {
        return $this->generated->create(['actor' => $actor, 'decidedAt' => $decidedAt]);
    }
}
