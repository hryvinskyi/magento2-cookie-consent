<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

/**
 * Adds counted records to the two statistics, and runs a counting step as one transaction
 *
 * The transaction is the default connection's, which the watermark's table shares, so the counting watermark is
 * claimed and moved in the same transaction as the numbers it covers.
 *
 * @phpstan-import-type DecisionIncrement from Tally
 * @phpstan-import-type GrantIncrement from Tally
 */
interface StatisticsLedgerInterface
{
    /**
     * Run the work in one transaction
     *
     * All of it is committed, or none of it when it throws, and the exception goes on to the caller.
     *
     * @param callable():int $work
     * @return int what the work returned
     * @throws \Throwable whatever the work threw, after the rollback
     */
    public function transactionally(callable $work): int;

    /**
     * Add each count to the decisions of its day, store and method; a missing row starts at the count
     *
     * @param list<DecisionIncrement> $increments
     * @return void
     */
    public function addDecisions(array $increments): void;

    /**
     * Add each count to the grants of its day, store and category; a missing row starts at the count
     *
     * The grants are those of the decisions with a choice (accept all, an own choice, reject all) only.
     *
     * @param list<GrantIncrement> $increments
     * @return void
     */
    public function addGrants(array $increments): void;
}
