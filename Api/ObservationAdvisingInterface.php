<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;

/**
 * The advising run: the only code that calls an advisor, the only place a suggestion is stored, and the only one
 * that declares a tracker without a person
 *
 * Where it runs: a cron job, a console command, an admin action. In a storefront, REST, SOAP or GraphQL request it
 * refuses before doing anything; a request that emulates the storefront (rendering a store's email, for one)
 * reports the storefront for as long as the emulation lasts and is refused for that time, so a caller runs it
 * outside the emulation. Inside an open database transaction it refuses too: an advisor may take seconds, and
 * nothing may hold a transaction open across one.
 *
 * One run at a time: a named lock taken without waiting; a run that finds it held ends at once as
 * AdvisingReportInterface::STOPPED_BUSY and asks nobody. The lock is released however the run ends.
 *
 * Which observations: waiting ones for which some advisor of the pool is still due — it has stored no suggestion for
 * the observation, has attempts left (or no limit) and was not asked about it today (UTC). Those the server saw
 * come first, then the most days seen, then the oldest. For each, every due advisor in pool order is asked, outside
 * any transaction; then one statement records the attempt and the day (a suggested and a nothing answer count, an
 * unavailable one does not) and stores the suggestion if there is one. A stored suggestion is never overwritten,
 * and its advisor is not asked about that observation again. An advisor that answers unavailable is not asked
 * again in the same run. A suggestion for another observation, or in another advisor's name, is discarded and
 * logged.
 *
 * After an observation's advisors were asked, the suggestion policy decides on it: a name a declared tracker
 * already matches is removed from the inbox; otherwise it waits for a person, or — only with automatic declaration
 * switched on, within the run's and the day's caps, never into the essential category — its suggestion is declared
 * as a tracker that is not reviewed, one transaction per observation. A tracker rule that refuses is a skip, not a
 * failure of the run. Unless its time ran out, the run then decides again on the waiting observations no advisor
 * was due for, which may have become declarable since (another day seen, a new day's cap). With automatic
 * declaration off the run declares nothing.
 *
 * The run ends by flushing announced policy changes (PolicyChangeInterface::flush()), however it ends: a process
 * that is not an admin request has nobody else to do it. That one flush cleans the caches and stores the snapshots
 * for every tracker the run declared. It changes no category.
 *
 * @api
 */
interface ObservationAdvisingInterface
{
    /**
     * Ask the advisors about the waiting observations that are due
     *
     * Stops after $limit observations or $seconds of wall time, whichever comes first; the time is checked before
     * each call to an advisor.
     *
     * @param int $limit how many observations to look at, at most; 0 or less looks at none
     * @param int $seconds how long the run may call advisors; 0 or less calls none
     * @return AdvisingReportInterface
     * @throws \LogicException called in a storefront or web API area, or inside a database transaction
     */
    public function adviseWaiting(int $limit, int $seconds): AdvisingReportInterface;

    /**
     * Ask the advisors about one observation, for a person who asked for it
     *
     * The same rules, the same lock, the configured time bound: an advisor that is not due for the observation is
     * not asked, and the policy decides on the observation whether or not one was. An observation that does not
     * exist or is not waiting is not looked at.
     *
     * @param int $observationId
     * @return AdvisingReportInterface
     * @throws \LogicException called in a storefront or web API area, or inside a database transaction
     */
    public function adviseOne(int $observationId): AdvisingReportInterface;
}
