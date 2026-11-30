<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * A person's acts on what advisors proposed, and why a proposal is still waiting
 *
 * A suggestion is identified by its observation and its advisor. Admin code calls this, from any area but a
 * storefront or web API request: called there, every method throws a \LogicException before it reads anything.
 * A tracker is created or deleted only through the tracker repository, so every tracker rule applies, and each
 * write announces a policy change as any tracker write does; an admin request flushes it when its response is
 * sent, any other caller flushes it itself once its work is committed.
 *
 * @api
 */
interface SuggestionReviewInterface
{
    /** The verdict code of an observation a suggestion would be declared for now */
    public const VERDICT_DECLARE = 'declare';

    /** The verdict code of an observation a declared tracker already matches: it is removed, nothing is declared */
    public const VERDICT_CLOSE = 'close';

    /** The verdict code of an observation that is not waiting: there is nothing left to decide */
    public const VERDICT_NOT_WAITING = 'not_waiting';

    /**
     * Declare the advisor's suggestion for a waiting observation as it stands, the essential category included
     *
     * The tracker is reviewed; its origin is the advisor's code, and the catalogue's suggestion becomes a catalogue
     * tracker worded by the catalogue's phrases. The tracker is saved and the observation becomes declared with
     * the tracker's id in one transaction: a refusal leaves the observation waiting and stores no tracker.
     *
     * @param int $observationId
     * @param string $advisor the advisor's code
     * @return TrackerInterface the tracker as stored
     * @throws NoSuchEntityException the observation does not exist
     * @throws SuggestionReviewException SuggestionReviewReason::NoSuggestion or SuggestionReviewReason::NotWaiting
     * @throws TrackerRuleException the tracker rules refuse the tracker, with their own reason
     * @throws CouldNotSaveException
     * @throws \LogicException called in a storefront or web API request
     * @see SuggestionReviewReason
     */
    public function accept(int $observationId, string $advisor): TrackerInterface;

    /**
     * Undo a tracker that was declared for an observation and is not reviewed yet
     *
     * The tracker is deleted, and its observation goes back to waiting, barred from automatic declaration for
     * good, in one transaction. The day it was declared on keeps counting for that day's cap.
     *
     * @param int $trackerId
     * @return void
     * @throws NoSuchEntityException the tracker does not exist
     * @throws SuggestionReviewException SuggestionReviewReason::Reviewed or SuggestionReviewReason::NoObservation
     * @throws TrackerRuleException the tracker rules refuse the delete, with their own reason
     * @throws CouldNotDeleteException
     * @throws \LogicException called in a storefront or web API request
     * @see SuggestionReviewReason
     */
    public function undo(int $trackerId): void;

    /**
     * The policy's verdict for the observation now, as one reason code; changes nothing
     *
     * VERDICT_DECLARE, VERDICT_CLOSE, or why it waits for a person, first reason first: `no_suggestion`,
     * `auto_off`, `barred`, `category_unknown`, `essential`, `below_threshold`, `wildcard`, `provider_unknown`,
     * `too_few_days`, `run_cap` (never, for a question about one observation), `day_cap`. An observation that is
     * not waiting answers VERDICT_NOT_WAITING.
     *
     * @param int $observationId
     * @return string
     * @throws NoSuchEntityException the observation does not exist
     * @throws \LogicException called in a storefront or web API request
     */
    public function explain(int $observationId): string;
}
