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
 * Makes a split of counts on a basis: the asked visits are counted only on the visits basis
 *
 * @phpstan-import-type CountsOfChoices from ChoiceCountsInterface
 */
class ChoiceSplits
{
    /**
     * @param ChoiceShares $shares
     * @param OverviewValueFactoryInterface $values
     */
    public function __construct(
        private readonly ChoiceShares $shares,
        private readonly OverviewValueFactoryInterface $values
    ) {
    }

    /**
     * The split of the counts
     *
     * @param ChoiceBasis $basis
     * @param CountsOfChoices $counts
     * @return ChoiceSplitInterface
     */
    public function of(ChoiceBasis $basis, array $counts): ChoiceSplitInterface
    {
        $split = $this->shares->split(
            $counts['accept_all'],
            $counts['custom'],
            $counts['reject_all'],
            $basis === ChoiceBasis::Visits ? $counts['asked'] : null,
            $counts['signal']
        );

        return $this->values->split(
            $basis,
            $split['total'],
            $counts['accept_all'],
            $counts['custom'],
            $counts['reject_all'],
            $split['no_choice'],
            $split['accept_all_share'],
            $split['custom_share'],
            $split['reject_all_share'],
            $split['no_choice_share'],
            $counts['signal'],
            $split['signal_share']
        );
    }

    /**
     * Counts added together
     *
     * @param list<CountsOfChoices> $counts
     * @return CountsOfChoices
     */
    public function sum(array $counts): array
    {
        $sum = ChoiceCountsInterface::NONE;
        foreach ($counts as $one) {
            $sum['accept_all'] += $one['accept_all'];
            $sum['custom'] += $one['custom'];
            $sum['reject_all'] += $one['reject_all'];
            $sum['signal'] += $one['signal'];
            $sum['asked'] += $one['asked'];
        }

        return $sum;
    }
}
