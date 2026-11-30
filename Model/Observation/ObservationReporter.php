<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNamesInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcherInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Records sightings in the bounded inbox
 *
 * For each of the first 50 names of a call, in this order:
 * 1. a name that could never be declared exactly (outside the tracker-pattern alphabet, longer than 128
 *    characters, or holding `*`) is not stored; how many were dropped is added to a counter, one write a call;
 * 2. a name the module itself writes, and a name a declared tracker matches, is not an observation: it is
 *    skipped, and its waiting row, if any, is removed, since it is not unknown;
 * 3. a name the inbox holds, whatever its status, is touched only when something would change — a later UTC day
 *    (one more day seen, at most once a day) or evidence rising from browser to server; an ignored name stays
 *    ignored and its sightings still count;
 * 4. a new name is stored as waiting with the call's evidence, path and initiator, each judged by the name rules
 *    first; neither is ever overwritten by a later report;
 * 5. at the cap, a new name takes the place of a waiting row the cap rules let it evict, or it is dropped;
 * 6. two calls storing one new name at once end with one row: the second treats it as known.
 *
 * What it decides from — the matcher and the known names — comes from the module's cache, so a call whose names
 * are all matched or already counted today with evidence that cannot rise runs no query and writes nothing. It
 * writes nothing at all while the caller holds an open transaction: a report must neither take part in work it
 * cannot see nor roll it back.
 *
 * It never throws: it is called from a cookie write and from an anonymous request. A failure is logged with the
 * exception's class, code and place only — never its message, which could quote a reported name.
 *
 * @phpstan-type Sighting array{kind: StorageKind, evidence: Evidence, day: string, path: string, initiator: string}
 */
class ObservationReporter implements ObservationReporterInterface
{
    public const MAX_NAMES = 50;

    /** On how many days a name never stored before has been seen */
    private const NEW_NAME_DAYS = 1;

    private const DAY_FORMAT = 'Y-m-d';

    /**
     * @param ObservationSettingsInterface $settings
     * @param NameRules $nameRules
     * @param CapRules $capRules
     * @param DeclaredMatcherInterface $declared
     * @param OwnStorageNamesInterface $own
     * @param KnownNamesInterface $knownNames
     * @param ObservationRowsInterface $observations
     * @param ReportRowsInterface $rows
     * @param UndeclarableNamesInterface $undeclarable
     * @param ClockInterface $clock
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ObservationSettingsInterface $settings,
        private readonly NameRules $nameRules,
        private readonly CapRules $capRules,
        private readonly DeclaredMatcherInterface $declared,
        private readonly OwnStorageNamesInterface $own,
        private readonly KnownNamesInterface $knownNames,
        private readonly ObservationRowsInterface $observations,
        private readonly ReportRowsInterface $rows,
        private readonly UndeclarableNamesInterface $undeclarable,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function report(
        int $storeId,
        array $names,
        StorageKind $kind,
        Evidence $evidence,
        string $path = '',
        string $initiator = ''
    ): void {
        try {
            $this->record($storeId, $names, $kind, $evidence, $path, $initiator);
        } catch (\Throwable $e) {
            $this->logger->error(
                'A report of observed storage names could not be recorded.',
                ['exception_class' => $e::class, 'code' => $e->getCode(), 'at' => $e->getFile() . ':' . $e->getLine()]
            );
        }
    }

    /**
     * Apply the rules to the first names of the call, unless the store collects no names
     *
     * @param int $storeId
     * @param list<string> $names
     * @param StorageKind $kind
     * @param Evidence $evidence
     * @param string $path
     * @param string $initiator
     * @return void
     */
    private function record(
        int $storeId,
        array $names,
        StorageKind $kind,
        Evidence $evidence,
        string $path,
        string $initiator
    ): void {
        if (!$this->settings->isEnabled($storeId) || $this->rows->inTransaction()) {
            return;
        }

        $declarable = [];
        $dropped = 0;
        foreach (array_slice($names, 0, self::MAX_NAMES) as $name) {
            if ($this->nameRules->isDeclarable($name)) {
                $declarable[$name] = true;
                continue;
            }
            ++$dropped;
        }

        if ($declarable !== []) {
            $sighting = [
                'kind' => $kind,
                'evidence' => $evidence,
                'day' => gmdate(self::DAY_FORMAT, $this->clock->now()->getTimestamp()),
                'path' => $this->nameRules->path($path),
                'initiator' => $this->nameRules->initiator($initiator),
            ];
            $matcher = $this->declared->matcher();
            try {
                foreach (array_keys($declarable) as $name) {
                    $this->sight((string) $name, $sighting, $matcher);
                }
            } finally {
                $this->knownNames->store();
            }
        }

        if ($dropped > 0) {
            $this->undeclarable->add($dropped);
        }
    }

    /**
     * Apply the rules that follow the grammar to one declarable name
     *
     * @param string $name
     * @param Sighting $sighting
     * @param TrackerMatcherInterface $matcher
     * @return void
     */
    private function sight(string $name, array $sighting, TrackerMatcherInterface $matcher): void
    {
        $kind = $sighting['kind'];
        $known = $this->knownNames->get($kind, $name);

        if ($this->own->covers($kind, $name) || $matcher->match($name, $kind) !== null) {
            if ($known !== null) {
                if ($known['status'] === ObservationStatus::Waiting) {
                    $this->rows->removeWaiting($kind, $name);
                }
                $this->knownNames->remove($kind, $name);
            }

            return;
        }

        if ($known !== null) {
            if (!$this->changes($known['day'], $known['evidence'], $sighting['evidence'], $sighting['day'])) {
                return;
            }
            if ($this->rows->touch($kind, $name, $sighting['evidence'], $sighting['day'])) {
                $this->knownNames->put(
                    $kind,
                    $name,
                    max($known['day'], $sighting['day']),
                    $this->risen($known['evidence'], $sighting['evidence']),
                    $known['status']
                );

                return;
            }
            if ($this->refresh($kind, $name)) {
                return;
            }
        }

        $this->add($name, $sighting);
    }

    /**
     * Store a name the inbox does not hold, making room at the cap if the cap rules allow it
     *
     * @param string $name
     * @param Sighting $sighting
     * @return void
     */
    private function add(string $name, array $sighting): void
    {
        $kind = $sighting['kind'];
        if ($this->rows->countWaiting() >= $this->settings->getCap() && !$this->makeRoom($sighting['evidence'])) {
            return;
        }

        if ($this->rows->insert(
            $kind,
            $name,
            $sighting['evidence'],
            $sighting['day'],
            $sighting['path'],
            $sighting['initiator']
        )) {
            $this->knownNames->put($kind, $name, $sighting['day'], $sighting['evidence'], ObservationStatus::Waiting);

            return;
        }

        $this->rows->touch($kind, $name, $sighting['evidence'], $sighting['day']);
        $this->refresh($kind, $name);
    }

    /**
     * Evict the waiting row the cap rules let a new name of this evidence take the place of
     *
     * @param Evidence $evidence
     * @return bool whether a row was evicted
     */
    private function makeRoom(Evidence $evidence): bool
    {
        foreach ($this->capRules->candidates($evidence, self::NEW_NAME_DAYS) as $candidate) {
            $row = $this->rows->evictable($candidate['evidence'], $candidate['maxDays']);
            if ($row === null) {
                continue;
            }
            if (!$this->rows->evict($row['observation_id'])) {
                return false;
            }
            $victimKind = StorageKind::tryFrom($row['storage_kind']);
            if ($victimKind !== null) {
                $this->knownNames->remove($victimKind, $row['name']);
            }

            return true;
        }

        return false;
    }

    /**
     * Note what the table holds for the name
     *
     * @param StorageKind $kind
     * @param string $name
     * @return bool whether the table holds the name
     */
    private function refresh(StorageKind $kind, string $name): bool
    {
        $row = $this->observations->byName($kind, $name);
        if ($row === null) {
            $this->knownNames->remove($kind, $name);

            return false;
        }

        $evidence = Evidence::tryFrom($row['evidence']);
        $status = ObservationStatus::tryFrom($row['status']);
        if ($evidence === null || $status === null) {
            $this->knownNames->remove($kind, $name);

            return true;
        }
        $this->knownNames->put($kind, $name, $row['last_seen_on'], $evidence, $status);

        return true;
    }

    /**
     * Whether a sighting changes a known name: a later day, or evidence that rises
     *
     * @param string $knownDay
     * @param Evidence $knownEvidence
     * @param Evidence $evidence
     * @param string $day
     * @return bool
     */
    private function changes(string $knownDay, Evidence $knownEvidence, Evidence $evidence, string $day): bool
    {
        return $knownDay < $day || $this->risen($knownEvidence, $evidence) !== $knownEvidence;
    }

    /**
     * The evidence after a sighting: server once either says server
     *
     * @param Evidence $known
     * @param Evidence $sighting
     * @return Evidence
     */
    private function risen(Evidence $known, Evidence $sighting): Evidence
    {
        return $known === Evidence::Server || $sighting === Evidence::Server ? Evidence::Server : Evidence::Browser;
    }
}
