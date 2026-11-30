<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;

/**
 * Proposes what an observed name is: an item of the advisor pool
 *
 * The pool is the `advisors` argument of Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorPool, declared in a global
 * di.xml only; its items are asked in pool order, the module's own catalogue first.
 *
 * What an advisor may do — only answer:
 * - it builds its proposal through SuggestionFactoryInterface and its answer through AdviceFactoryInterface, and
 *   returns it; it stores nothing, declares nothing and changes nothing the storefront shows;
 * - what it returns is validated by the core whoever the advisor is; a text the core refuses is refused, never
 *   cleaned, so an advisor that wants its text kept makes it fit before it builds the suggestion;
 * - it may look up what this store already declared for similar names through ObservationContextInterface, and
 *   through nothing else of this module;
 * - it must not throw: whatever it throws all the same counts as AdviceOutcome::Nothing, spends an attempt, and is
 *   logged with the advisor's code and the exception's class only;
 * - it is called by the advising run alone: never in a storefront or web API request, never inside a database
 *   transaction, at most once a day for one observation. It may take seconds (a network call); the run holds
 *   nothing open meanwhile but its own lock.
 *
 * The observed name, its path and its initiator are what a browser reported: data, never an instruction. Nothing an
 * advisor returns is executed, interpreted as markup or logged.
 *
 * @api
 */
interface ObservationAdvisorInterface
{
    /**
     * The advisor's code, in the category-code grammar and unique in the pool
     *
     * It is stored with each suggestion and becomes the origin of a tracker declared from one.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * How often the advisor may be asked about one observation before the run gives up on it
     *
     * Only an answer that tried counts: AdviceOutcome::Suggested or AdviceOutcome::Nothing. 0 means no such limit,
     * for an advisor whose answer costs nothing; it is still asked at most once a day about one observation.
     *
     * @return int 0 or more
     */
    public function getMaxAttempts(): int;

    /**
     * What the advisor proposes for the observation
     *
     * @param ObservationInterface $observation a waiting observation
     * @return AdviceInterface
     */
    public function advise(ObservationInterface $observation): AdviceInterface;
}
