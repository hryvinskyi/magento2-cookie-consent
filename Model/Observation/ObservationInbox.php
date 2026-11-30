<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\ObservationInboxInterface;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * A person's acts on the inbox
 *
 * Each act reads the observation, refuses one in the wrong status, and changes it only on the condition that it is
 * still in the status it was read in; an act another person finished first is refused the same way. The declared
 * trackers a classification checks against are read from the table, not from a cache: the answer decides what is
 * created.
 *
 * A classification and an ignore stamp the row with the time and no name: this contract is not told who acts.
 * After every act the known names are forgotten, so the reporter reads the inbox again before it next decides.
 */
class ObservationInbox implements ObservationInboxInterface
{
    /**
     * @param ObservationRepositoryInterface $observations
     * @param StatusRowsInterface $rows
     * @param TrackerFactoryInterface $trackerFactory
     * @param TrackerRepositoryInterface $trackers
     * @param DeclarationChecks $checks
     * @param KnownNamesInterface $knownNames
     * @param DecisionStamps $stamps
     */
    public function __construct(
        private readonly ObservationRepositoryInterface $observations,
        private readonly StatusRowsInterface $rows,
        private readonly TrackerFactoryInterface $trackerFactory,
        private readonly TrackerRepositoryInterface $trackers,
        private readonly DeclarationChecks $checks,
        private readonly KnownNamesInterface $knownNames,
        private readonly DecisionStamps $stamps
    ) {
    }

    /**
     * @inheritDoc
     */
    public function classify(int $id, string $categoryCode, string $pattern): TrackerInterface
    {
        $observation = $this->inStatus($id, ObservationStatus::Waiting);

        $declared = $this->checks->declaredFor($observation);
        if ($declared !== null) {
            $this->rows->deleteWaiting($id);
            $this->knownNames->forget();

            return $declared;
        }

        if ($this->checks->contradicts($pattern, $observation->getName())) {
            throw new ObservationRuleException(ObservationRuleReason::PatternMismatch);
        }
        $tracker = $this->trackerFactory->observed($pattern, $observation->getStorageKind(), $categoryCode);
        $stamp = $this->stamps->unnamed();

        $this->rows->openTransaction();
        try {
            $saved = $this->trackers->save($tracker);
            $trackerId = $saved->getId();
            if ($trackerId === null || !$this->rows->markDeclared($id, $trackerId, $stamp)) {
                throw new ObservationRuleException(ObservationRuleReason::Status);
            }
            $this->rows->commitTransaction();
        } catch (ObservationRuleException | TrackerRuleException | LocalizedException $e) {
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
     * @inheritDoc
     */
    public function ignore(int $id): void
    {
        $this->inStatus($id, ObservationStatus::Waiting);
        $stamp = $this->stamps->unnamed();
        try {
            $changed = $this->rows->markIgnored($id, $stamp);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('The observation could not be changed.'), $e);
        }
        $this->changed($id, $changed);
    }

    /**
     * @inheritDoc
     */
    public function restore(int $id): void
    {
        $this->inStatus($id, ObservationStatus::Ignored);
        try {
            $changed = $this->rows->markRestored($id);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('The observation could not be changed.'), $e);
        }
        $this->changed($id, $changed);
    }

    /**
     * The observation, refused unless it is in the status the act starts from
     *
     * @param int $id
     * @param ObservationStatus $from
     * @return ObservationInterface
     * @throws ObservationRuleException
     * @throws NoSuchEntityException
     */
    private function inStatus(int $id, ObservationStatus $from): ObservationInterface
    {
        $observation = $this->observations->getById($id);
        if ($observation->getStatus() !== $from) {
            throw new ObservationRuleException(ObservationRuleReason::Status);
        }

        return $observation;
    }

    /**
     * Finish a status change: refuse it when the row was no longer in its status, then forget the known names
     *
     * @param int $id
     * @param bool $changed
     * @return void
     * @throws ObservationRuleException
     * @throws NoSuchEntityException
     */
    private function changed(int $id, bool $changed): void
    {
        if (!$changed) {
            $this->observations->getById($id);
            throw new ObservationRuleException(ObservationRuleReason::Status);
        }
        $this->knownNames->forget();
    }
}
