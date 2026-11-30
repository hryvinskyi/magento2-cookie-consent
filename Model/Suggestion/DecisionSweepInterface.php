<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Magento\Framework\Exception\CouldNotSaveException;

/**
 * The advising run's second walk: deciding again on the observations no advisor was due for
 *
 * @phpstan-type SweepResult array{declared: int, outOfTime: bool}
 */
interface DecisionSweepInterface
{
    /**
     * Decide on every waiting observation that could be declared without a person, best first
     *
     * It goes on until none is left, a cap is reached or the time is up; the time is checked before each
     * decision. With automatic declaration off it reads nothing and decides nothing.
     *
     * @param int $deadline the time the run must stop at, in seconds since the epoch on the module's clock
     * @param int|null $observationId only this observation; null for every one that could be declared
     * @param PolicyFacts $facts the run's facts
     * @param list<int> $decided ids the run already decided on
     * @return SweepResult how many trackers were declared, and whether the time ran out first
     * @throws CouldNotSaveException
     */
    public function sweep(int $deadline, ?int $observationId, PolicyFacts $facts, array $decided): array;
}
