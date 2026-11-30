<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Trackers in memory, as the repository keeps them: a pattern another tracker of the kind has is refused as taken,
 * and a test can make the next save refused with any reason
 */
class TrackerStoreFake implements TrackerRepositoryInterface
{
    /**
     * @var array<int, TrackerFake>
     */
    public array $trackers = [];

    /**
     * The next save is refused with this reason, once
     *
     * @var TrackerRuleReason|null
     */
    public ?TrackerRuleReason $refuseNext = null;

    /**
     * Every save and delete, in order
     *
     * @var list<string>
     */
    public array $writes = [];

    /**
     * @var int
     */
    private int $nextId = 500;

    /**
     * Hold a tracker as already stored
     */
    public function hold(TrackerFake $tracker): TrackerFake
    {
        $tracker->id ??= $this->nextId++;
        $this->trackers[$tracker->id] = $tracker;

        return $tracker;
    }

    public function save(TrackerInterface $tracker): TrackerInterface
    {
        $this->writes[] = 'save ' . $tracker->getPattern();
        $refusal = $this->refuseNext;
        $this->refuseNext = null;
        if ($refusal !== null) {
            throw new TrackerRuleException($refusal);
        }
        $taken = $this->find($tracker->getStorageKind(), $tracker->getPattern());
        if ($taken !== null && $taken->getId() !== $tracker->getId()) {
            throw new TrackerRuleException(TrackerRuleReason::PatternTaken);
        }
        if (!$tracker instanceof TrackerFake) {
            throw new \LogicException('The fake stores only tracker fakes.');
        }

        return $this->hold($tracker);
    }

    public function getById(int $id): TrackerInterface
    {
        return $this->trackers[$id] ?? throw new NoSuchEntityException(__('No tracker %1.', $id));
    }

    public function find(StorageKind $kind, string $pattern): ?TrackerInterface
    {
        foreach ($this->trackers as $tracker) {
            if ($tracker->getStorageKind() === $kind && $tracker->getPattern() === $pattern) {
                return $tracker;
            }
        }

        return null;
    }

    public function deleteById(int $id): void
    {
        $tracker = $this->getById($id);
        if ($tracker->isRequired()) {
            throw new TrackerRuleException(TrackerRuleReason::RequiredLocked);
        }
        $this->writes[] = 'delete ' . $tracker->getPattern();
        unset($this->trackers[$id]);
    }
}
