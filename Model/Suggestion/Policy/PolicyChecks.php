<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Policy;

/**
 * The conditions of automatic declaration a chosen suggestion must pass, in the order they are asked
 *
 * The set and the order are fixed here, one constructor parameter for each check, and not a list a module adds to
 * or takes from: a setting may make automatic declaration stricter or switch it off, never looser. The order puts
 * what a person set first and the counts last, so the day's count is read only for a suggestion that passed all
 * the others.
 */
class PolicyChecks
{
    /**
     * @param AutoOffCheck $autoOff
     * @param BarredCheck $barred
     * @param CategoryUnknownCheck $categoryUnknown
     * @param EssentialCheck $essential
     * @param ThresholdCheck $threshold
     * @param WildcardCheck $wildcard
     * @param ProviderCheck $provider
     * @param DaysCheck $days
     * @param RunCapCheck $runCap
     * @param DayCapCheck $dayCap
     */
    public function __construct(
        private readonly AutoOffCheck $autoOff,
        private readonly BarredCheck $barred,
        private readonly CategoryUnknownCheck $categoryUnknown,
        private readonly EssentialCheck $essential,
        private readonly ThresholdCheck $threshold,
        private readonly WildcardCheck $wildcard,
        private readonly ProviderCheck $provider,
        private readonly DaysCheck $days,
        private readonly RunCapCheck $runCap,
        private readonly DayCapCheck $dayCap
    ) {
    }

    /**
     * The checks, first asked first
     *
     * @return list<PolicyCheckInterface>
     */
    public function inOrder(): array
    {
        return [
            $this->autoOff,
            $this->barred,
            $this->categoryUnknown,
            $this->essential,
            $this->threshold,
            $this->wildcard,
            $this->provider,
            $this->days,
            $this->runCap,
            $this->dayCap,
        ];
    }
}
