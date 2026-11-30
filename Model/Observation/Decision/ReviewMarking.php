<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Marks a tracker nobody reviewed as reviewed by a person, and stamps the observation declared as it, in one
 * transaction on the connection the tracker and observation tables share
 *
 * The tracker is saved through the tracker repository, so every tracker rule applies and its change is journalled as
 * any tracker save is. A tracker already reviewed is left as it is, so a second click changes nothing.
 */
class ReviewMarking
{
    /**
     * @param TrackerRepositoryInterface $trackers
     * @param StatusRowsInterface $rows
     */
    public function __construct(
        private readonly TrackerRepositoryInterface $trackers,
        private readonly StatusRowsInterface $rows
    ) {
    }

    /**
     * Mark the tracker reviewed, stamped
     *
     * @param int $trackerId
     * @param DecisionStamp $stamp
     * @return void
     * @throws NoSuchEntityException
     * @throws TrackerRuleException
     * @throws CouldNotSaveException
     */
    public function markReviewed(int $trackerId, DecisionStamp $stamp): void
    {
        $tracker = $this->trackers->getById($trackerId);
        if ($tracker->isReviewed()) {
            return;
        }

        $this->rows->openTransaction();
        try {
            $this->trackers->save($tracker->markReviewed());
            $this->rows->stampDeclaredAs($trackerId, $stamp);
            $this->rows->commitTransaction();
        } catch (TrackerRuleException | CouldNotSaveException $e) {
            $this->rows->rollBackTransaction();
            throw $e;
        } catch (\Exception $e) {
            $this->rows->rollBackTransaction();
            throw new CouldNotSaveException(__('The tracker could not be marked as reviewed.'), $e);
        }
    }
}
