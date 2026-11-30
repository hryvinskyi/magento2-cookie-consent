<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * What the advising run keeps of what advisors said: insert-or-keep, by observation and advisor
 *
 * The advising run is its only writer. A stored suggestion is never overwritten, and an advisor that stored one is
 * not due for that observation again.
 */
interface SuggestionStoreInterface
{
    /**
     * Which of the advisors are due for the observation, in the order given
     *
     * @param int $observationId
     * @param array<string,int> $maxAttempts each advisor's code to its attempt limit, 0 for none
     * @param string $today the UTC day, YYYY-MM-DD
     * @return list<string> the codes of the advisors that are due
     */
    public function dueAdvisors(int $observationId, array $maxAttempts, string $today): array;

    /**
     * Record that the advisor tried today, and keep its suggestion if it made one and none is stored yet
     *
     * One statement, with no transaction of its own.
     *
     * @param int $observationId
     * @param string $advisor
     * @param string $day the UTC day, YYYY-MM-DD
     * @param SuggestionInterface|null $suggestion
     * @return void
     */
    public function record(int $observationId, string $advisor, string $day, ?SuggestionInterface $suggestion): void;

    /**
     * Whether a database transaction is open, in which no advisor may be called
     *
     * @return bool
     */
    public function inTransaction(): bool;
}
