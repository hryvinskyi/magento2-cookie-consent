<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * The advising run's step after an observation's advisors were asked: ask the policy, then act on its verdict
 *
 * Only the advising run calls it, outside any transaction of its own; the step opens one per declaration.
 */
interface SuggestionDecisionInterface
{
    /**
     * Decide on the waiting observation with its stored suggestions, and declare, close or leave it waiting
     *
     * @param ObservationInterface $observation a waiting observation
     * @param PolicyFacts $facts the run's facts
     * @return bool whether a tracker was declared
     * @throws CouldNotSaveException
     */
    public function act(ObservationInterface $observation, PolicyFacts $facts): bool;
}
