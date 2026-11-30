<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * Declares the known trackers the trackers item asks for, by key, in one call to the known trackers service
 *
 * A key whose tracker is declared already — before the request, or by another person meanwhile — is answered
 * "already"; a key that names no catalogue entry is refused as `unknown_entry`; an entry the tracker rules refuse is
 * refused with their reason. A key sent twice answers the same both times.
 *
 * @phpstan-type KeyOutcome array{key: string, outcome: string, reason: string|null}
 */
class KnownTrackerAdditions
{
    /**
     * The reason of a key that names no catalogue entry
     */
    public const REASON_UNKNOWN_ENTRY = 'unknown_entry';

    /**
     * @param KnownTrackersInterface $knownTrackers
     * @param TrackerRepositoryInterface $trackerRepository
     * @param KnownTrackerKeys $knownKeys
     */
    public function __construct(
        private readonly KnownTrackersInterface $knownTrackers,
        private readonly TrackerRepositoryInterface $trackerRepository,
        private readonly KnownTrackerKeys $knownKeys
    ) {
    }

    /**
     * Declare the entries the keys name, one outcome per key in the order given
     *
     * @param list<string> $keys
     * @return list<KeyOutcome>
     * @throws CouldNotSaveException an entry could not be stored; the ones declared before it stay declared
     */
    public function add(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $undeclared = [];
        foreach ($this->knownTrackers->undeclared() as $entry) {
            $undeclared[$this->knownKeys->keyOf($entry)] ??= $entry;
        }

        $chosen = [];
        $outcomes = [];
        foreach ($keys as $key) {
            if (isset($undeclared[$key])) {
                $chosen[$key] = $undeclared[$key];
                continue;
            }
            $outcomes[$key] ??= $this->isDeclared($key)
                ? $this->outcome(RowOutcome::Already)
                : $this->outcome(RowOutcome::Refused, self::REASON_UNKNOWN_ENTRY);
        }
        $outcomes += $this->declared($chosen);

        return array_map(
            static fn (string $key): array => ['key' => $key] + $outcomes[$key],
            $keys
        );
    }

    /**
     * Declare the chosen entries in one call; the outcome of each by key
     *
     * @param array<string,KnownTrackerInterface> $chosen
     * @return array<string, array{outcome: string, reason: string|null}>
     * @throws CouldNotSaveException
     */
    private function declared(array $chosen): array
    {
        if ($chosen === []) {
            return [];
        }

        $result = $this->knownTrackers->declare(array_values($chosen));
        $outcomes = [];
        foreach ($chosen as $key => $entry) {
            $reason = $result->getReason($entry);
            $outcomes[$key] = match ($reason) {
                null => $this->outcome(RowOutcome::Saved),
                TrackerRuleReason::PatternTaken => $this->outcome(RowOutcome::Already),
                default => $this->outcome(RowOutcome::Refused, $reason->value),
            };
        }

        return $outcomes;
    }

    /**
     * Whether a tracker of the key's storage kind and pattern is declared
     *
     * @param string $key
     * @return bool
     */
    private function isDeclared(string $key): bool
    {
        $named = $this->knownKeys->parse($key);

        return $named !== null && $this->trackerRepository->find($named['kind'], $named['pattern']) !== null;
    }

    /**
     * An outcome without its key
     *
     * @param RowOutcome $outcome
     * @param string|null $reason
     * @return array{outcome: string, reason: string|null}
     */
    private function outcome(RowOutcome $outcome, ?string $reason = null): array
    {
        return ['outcome' => $outcome->value, 'reason' => $reason];
    }
}
