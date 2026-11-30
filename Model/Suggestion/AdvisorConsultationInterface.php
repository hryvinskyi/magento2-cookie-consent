<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;

/**
 * Asks one advisor about one observation and keeps what it said
 *
 * Only the advising run calls it, outside any transaction and holding nothing open but the run's lock.
 */
interface AdvisorConsultationInterface
{
    /**
     * Ask the advisor, then record the attempt and store its suggestion in one statement
     *
     * A suggested and a nothing answer spend an attempt; an unavailable one records nothing. An advisor that
     * throws answers nothing, and that is logged with its code and the exception's class only. A suggestion for
     * another observation, in another advisor's name, or one the suggestion factory refuses when it is built
     * again, is discarded and logged, and the answer counts as nothing.
     *
     * @param string $code the advisor's code in the pool
     * @param ObservationAdvisorInterface $advisor
     * @param ObservationInterface $observation a waiting observation
     * @param string $today the UTC day, YYYY-MM-DD
     * @return AdviceOutcome how the call ended once checked: AdviceOutcome::Suggested only when a suggestion was
     *     stored
     */
    public function consult(
        string $code,
        ObservationAdvisorInterface $advisor,
        ObservationInterface $observation,
        string $today
    ): AdviceOutcome;
}
