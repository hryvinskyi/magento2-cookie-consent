<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Trackers held in memory; a test can make every save refused with a reason, as the tracker rules would
 *
 * Records whether the observation table had a transaction open at each save.
 */
class TrackerRepositoryFake implements TrackerRepositoryInterface
{
    /**
     * @var array<int, TrackerInterface>
     */
    public array $trackers = [];

    /**
     * @var TrackerRuleReason|null
     */
    public ?TrackerRuleReason $refusal = null;

    /**
     * @var list<bool>
     */
    public array $savedInTransaction = [];

    /**
     * @var int
     */
    private int $nextId = 100;

    public function __construct(private readonly ?ObservationTableFake $table = null)
    {
    }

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
        $this->savedInTransaction[] = $this->table !== null
            && in_array('open', $this->table->transactions, true)
            && end($this->table->transactions) === 'open';
        if ($this->refusal !== null) {
            throw new TrackerRuleException($this->refusal);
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
        unset($this->trackers[$id]);
    }
}
