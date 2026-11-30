<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Trackers kept in memory; a save of a pattern the test names is refused with the reason it gives, or fails
 */
class TrackerRepositoryFake implements TrackerRepositoryInterface
{
    /**
     * Every tracker saved, in the order saved
     *
     * @var list<TrackerInterface>
     */
    public array $saved = [];

    /**
     * @param array<string, TrackerRuleReason> $refusals the reason a save of each pattern is refused with
     * @param list<string> $failures the patterns whose save fails in storage
     */
    public function __construct(
        private readonly array $refusals = [],
        private readonly array $failures = []
    ) {
    }

    public function save(TrackerInterface $tracker): TrackerInterface
    {
        $reason = $this->refusals[$tracker->getPattern()] ?? null;
        if ($reason !== null) {
            throw new TrackerRuleException($reason);
        }
        if (in_array($tracker->getPattern(), $this->failures, true)) {
            throw new CouldNotSaveException(__('The tracker "%1" could not be saved.', $tracker->getPattern()));
        }
        $this->saved[] = $tracker;

        return $tracker;
    }

    public function getById(int $id): TrackerInterface
    {
        throw new NoSuchEntityException(__('The tracker with ID "%1" does not exist.', $id));
    }

    public function find(StorageKind $kind, string $pattern): ?TrackerInterface
    {
        foreach ($this->saved as $tracker) {
            if ($tracker->getStorageKind() === $kind && $tracker->getPattern() === $pattern) {
                return $tracker;
            }
        }

        return null;
    }

    public function deleteById(int $id): void
    {
        throw new NoSuchEntityException(__('The tracker with ID "%1" does not exist.', $id));
    }
}
