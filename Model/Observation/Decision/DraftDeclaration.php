<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\DeclarationChecks;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNamesInterface;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Declares a waiting observation from a draft on the connection the observation, tracker and rule tables share
 *
 * Read first, outside the transaction: the observation, whether a declared tracker already gives its name, whether
 * the pattern contradicts the name, and the rule that already holds its host back. Then, in one transaction: the
 * tracker is saved, the observation becomes declared with it only while it still waits (the database decides by the
 * row it changes, so two people declaring one name declare it once), and the rule for the host is saved when none
 * holds it back yet. A refusal of any of them rolls all of it back and is returned as the outcome. After a commit
 * the reporter's known names are forgotten. A provider typed as the name the store goes by in the default scope, as
 * the page shows the store, is the store itself.
 */
class DraftDeclaration implements DraftDeclarationInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param ObservationRepositoryInterface $observations
     * @param StatusRowsInterface $rows
     * @param TrackerFactoryInterface $trackerFactory
     * @param TrackerRepositoryInterface $trackers
     * @param DeclarationChecks $checks
     * @param HostHoldBackInterface $hostHoldBack
     * @param DeclareOutcomeFactoryInterface $outcomes
     * @param KnownNamesInterface $knownNames
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(
        private readonly ObservationRepositoryInterface $observations,
        private readonly StatusRowsInterface $rows,
        private readonly TrackerFactoryInterface $trackerFactory,
        private readonly TrackerRepositoryInterface $trackers,
        private readonly DeclarationChecks $checks,
        private readonly HostHoldBackInterface $hostHoldBack,
        private readonly DeclareOutcomeFactoryInterface $outcomes,
        private readonly KnownNamesInterface $knownNames,
        private readonly StoreProviderInterface $storeProvider
    ) {
    }

    /**
     * @inheritDoc
     */
    public function declare(
        int $observationId,
        ObservationDraftInterface $draft,
        DecisionStamp $stamp
    ): DeclareOutcomeInterface {
        try {
            $observation = $this->observations->getById($observationId);
        } catch (NoSuchEntityException) {
            return $this->outcomes->refused(DeclareResult::Gone, $observationId, '');
        }
        $name = $observation->getName();
        if ($observation->getStatus() !== ObservationStatus::Waiting) {
            return $this->outcomes->refused(DeclareResult::NotWaiting, $observationId, $name);
        }

        $declared = $this->checks->declaredFor($observation);
        if ($declared !== null) {
            return $this->closed($observation, $declared);
        }

        $pattern = $draft->getPattern() === '' ? $name : $draft->getPattern();
        if ($this->checks->contradicts($pattern, $name)) {
            return $this->outcomes->refused(DeclareResult::PatternMismatch, $observationId, $name);
        }
        $host = $draft->holdsBackHost() ? $observation->getInitiator() : '';
        $holder = $host === '' ? null : $this->hostHoldBack->holderOf($host);
        $tracker = $this->trackerFactory->observed(
            $pattern,
            $observation->getStorageKind(),
            $draft->getCategoryCode(),
            $this->storeProvider->stored(trim($draft->getProvider()), self::DEFAULT_STORE_ID),
            $draft->getProviderUrl(),
            $draft->getPurpose(),
            $draft->getRetention()
        );

        $this->rows->openTransaction();
        try {
            $saved = $this->trackers->save($tracker);
            $trackerId = $saved->getId();
            if ($trackerId === null || !$this->rows->markDeclared($observationId, $trackerId, $stamp)) {
                throw new ObservationRuleException(ObservationRuleReason::Status);
            }
            $rule = $host === '' || $holder !== null
                ? $holder
                : $this->hostHoldBack->holdBack($host, $saved->getCategoryCode(), $draft->getProvider());
            $this->rows->commitTransaction();
        } catch (ObservationRuleException) {
            $this->rows->rollBackTransaction();

            return $this->outcomes->refused(DeclareResult::NotWaiting, $observationId, $name);
        } catch (TrackerRuleException $e) {
            $this->rows->rollBackTransaction();
            $reason = $e->getReason()->value;

            return $this->outcomes->refused(DeclareResult::TrackerRefused, $observationId, $name, $reason);
        } catch (BlockingRuleException $e) {
            $this->rows->rollBackTransaction();
            $reason = $e->getReason()->value;

            return $this->outcomes->refused(DeclareResult::RuleRefused, $observationId, $name, $reason);
        } catch (CouldNotSaveException $e) {
            $this->rows->rollBackTransaction();
            throw $e;
        } catch (\Exception $e) {
            $this->rows->rollBackTransaction();
            throw new CouldNotSaveException(__('The observation could not be declared.'), $e);
        }
        $this->knownNames->forget();

        return $this->declared($observationId, $name, $trackerId, $saved, $host, $rule, $holder === null);
    }

    /**
     * A declared tracker already gives the name: the observation goes, nothing is created
     *
     * @param ObservationInterface $observation
     * @param TrackerInterface $declared
     * @return DeclareOutcomeInterface
     */
    private function closed(ObservationInterface $observation, TrackerInterface $declared): DeclareOutcomeInterface
    {
        $this->rows->deleteWaiting($observation->getId());
        $this->knownNames->forget();

        return $this->outcomes->declared(
            DeclareResult::AlreadyDeclared,
            $observation->getId(),
            $observation->getName(),
            (int) $declared->getId(),
            $declared->getPattern(),
            $declared->getCategoryCode()
        );
    }

    /**
     * The outcome of a committed declaration
     *
     * @param int $observationId
     * @param string $name
     * @param int $trackerId
     * @param TrackerInterface $tracker
     * @param string $host the host that wrote the name; empty when none is held back
     * @param BlockingRuleInterface|null $rule the rule that holds the host back; null when none was asked for
     * @param bool $created whether that rule was created by this declaration
     * @return DeclareOutcomeInterface
     */
    private function declared(
        int $observationId,
        string $name,
        int $trackerId,
        TrackerInterface $tracker,
        string $host,
        ?BlockingRuleInterface $rule,
        bool $created
    ): DeclareOutcomeInterface {
        $ruleId = $rule?->getId();
        if ($rule === null || $ruleId === null) {
            return $this->outcomes->declared(
                DeclareResult::Declared,
                $observationId,
                $name,
                $trackerId,
                $tracker->getPattern(),
                $tracker->getCategoryCode()
            );
        }

        return $this->outcomes->heldBack(
            $observationId,
            $name,
            $trackerId,
            $tracker->getPattern(),
            $tracker->getCategoryCode(),
            $created ? HoldBackResult::Created : HoldBackResult::Existing,
            $ruleId,
            $host,
            $rule->getLabel(),
            $rule->getCategoryCode(),
            $rule->isActive()
        );
    }
}
