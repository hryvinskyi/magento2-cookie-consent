<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Takes back a tracker declared for an observation before a person reviewed it
 */
interface TrackerUndoInterface
{
    /**
     * Delete the tracker and put its observation back to waiting, barred for good, in one transaction
     *
     * @param int $trackerId
     * @return void
     * @throws NoSuchEntityException
     * @throws SuggestionReviewException SuggestionReviewReason::Reviewed or SuggestionReviewReason::NoObservation
     * @throws TrackerRuleException
     * @throws CouldNotDeleteException
     */
    public function undo(int $trackerId): void;
}
