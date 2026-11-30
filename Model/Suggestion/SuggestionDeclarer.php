<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamps;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNamesInterface;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Declaring\TrackerDraftInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * The declaring transaction, shared by the advising run and a person's accept
 *
 * The transaction runs on the connection the observation, tracker and suggestion tables share. The observation's
 * row is stamped with the time and no name: the advising run is no person, and a person's acceptance reaches this
 * through a contract that is not told who accepts. After a commit the reporter's known names are forgotten, so it
 * reads the inbox again before it next decides.
 */
class SuggestionDeclarer implements SuggestionDeclarerInterface
{
    /**
     * @param TrackerDraftInterface $drafts
     * @param TrackerRepositoryInterface $trackers
     * @param StatusRowsInterface $rows
     * @param AutoDeclarationLogInterface $log
     * @param KnownNamesInterface $knownNames
     * @param LoggerInterface $logger
     * @param DecisionStamps $stamps
     */
    public function __construct(
        private readonly TrackerDraftInterface $drafts,
        private readonly TrackerRepositoryInterface $trackers,
        private readonly StatusRowsInterface $rows,
        private readonly AutoDeclarationLogInterface $log,
        private readonly KnownNamesInterface $knownNames,
        private readonly LoggerInterface $logger,
        private readonly DecisionStamps $stamps
    ) {
    }

    /**
     * @inheritDoc
     */
    public function declareAutomatically(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        string $day
    ): ?TrackerInterface {
        try {
            return $this->declareTracker($observation, $suggestion, false, $day);
        } catch (TrackerRuleException $e) {
            $this->skipped($observation, $suggestion, $e->getReason()->value);
        } catch (SuggestionReviewException $e) {
            $this->skipped($observation, $suggestion, $e->getReason()->value);
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function accept(ObservationInterface $observation, SuggestionInterface $suggestion): TrackerInterface
    {
        return $this->declareTracker($observation, $suggestion, true, null);
    }

    /**
     * Save the tracker and mark the observation declared in one transaction; stamp the day when one is given
     *
     * @param ObservationInterface $observation
     * @param SuggestionInterface $suggestion
     * @param bool $reviewed
     * @param string|null $day the day to stamp as the day of an automatic declaration; null for a person's
     * @return TrackerInterface
     * @throws SuggestionReviewException
     * @throws TrackerRuleException
     * @throws CouldNotSaveException
     */
    private function declareTracker(
        ObservationInterface $observation,
        SuggestionInterface $suggestion,
        bool $reviewed,
        ?string $day
    ): TrackerInterface {
        $tracker = $this->drafts->draft($observation, $suggestion, $reviewed);
        $stamp = $this->stamps->unnamed();

        $this->rows->openTransaction();
        try {
            $saved = $this->trackers->save($tracker);
            $trackerId = $saved->getId();
            if ($trackerId === null || !$this->rows->markDeclared($observation->getId(), $trackerId, $stamp)) {
                throw new SuggestionReviewException(SuggestionReviewReason::NotWaiting);
            }
            if ($day !== null) {
                $this->log->stamp($observation->getId(), $suggestion->getAdvisor(), $day);
            }
            $this->rows->commitTransaction();
        } catch (SuggestionReviewException | TrackerRuleException | LocalizedException $e) {
            $this->rows->rollBackTransaction();
            throw $e;
        } catch (\Exception $e) {
            $this->rows->rollBackTransaction();
            throw new CouldNotSaveException(__('The observation could not be declared.'), $e);
        }
        $this->knownNames->forget();

        return $saved;
    }

    /**
     * Log a skipped automatic declaration by ids and reason: the observed name is anyone's to invent
     *
     * @param ObservationInterface $observation
     * @param SuggestionInterface $suggestion
     * @param string $reason
     * @return void
     */
    private function skipped(ObservationInterface $observation, SuggestionInterface $suggestion, string $reason): void
    {
        $this->logger->info(
            'Cookie consent: an automatic declaration was skipped and the observation keeps waiting.',
            ['observation_id' => $observation->getId(), 'advisor' => $suggestion->getAdvisor(), 'reason' => $reason]
        );
    }
}
