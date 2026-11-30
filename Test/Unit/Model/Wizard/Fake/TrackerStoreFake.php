<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRow;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The declared trackers, kept in memory under the two rules the wizard meets: a tracker the platform cannot work
 * without stays in the essential category, and a category must exist
 */
class TrackerStoreFake implements TrackerRepositoryInterface, TrackerEditorListInterface
{
    /**
     * @var array<int, TrackerFake>
     */
    private array $trackers = [];

    /**
     * @var int
     */
    private int $nextId = 100;

    /**
     * @var int
     */
    public int $saves = 0;

    /**
     * The patterns of the trackers whose retention follows the consent lifetime setting
     *
     * @var list<string>
     */
    public array $followingLifetime = [];

    /**
     * @param list<string> $categories the codes of the categories that exist
     */
    public function __construct(private readonly array $categories)
    {
    }

    /**
     * Hold a tracker as stored, with the next id when it has none
     */
    public function hold(TrackerFake $tracker): TrackerFake
    {
        $tracker->id ??= $this->nextId++;
        $this->trackers[$tracker->id] = $tracker;
        ksort($this->trackers);

        return $tracker;
    }

    /**
     * Whether a category exists
     */
    public function hasCategory(string $code): bool
    {
        return in_array($code, $this->categories, true);
    }

    public function save(TrackerInterface $tracker): TrackerInterface
    {
        if (!$tracker instanceof TrackerFake) {
            throw new \LogicException('The fake stores only tracker fakes.');
        }
        if ($tracker->isRequired() && $tracker->getCategoryCode() !== 'necessary') {
            throw new TrackerRuleException(TrackerRuleReason::RequiredLocked);
        }
        if (!$this->hasCategory($tracker->getCategoryCode())) {
            throw new TrackerRuleException(TrackerRuleReason::CategoryUnknown);
        }
        ++$this->saves;

        return $this->hold($tracker);
    }

    public function getById(int $id): TrackerInterface
    {
        if (!isset($this->trackers[$id])) {
            throw new NoSuchEntityException(__('No tracker %1.', $id));
        }

        return clone $this->trackers[$id];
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

    public function forStore(int $storeId): array
    {
        $rows = [];
        foreach ($this->trackers as $id => $tracker) {
            $rows[] = new TrackerEditorRow(
                $id,
                $tracker->getPattern(),
                $tracker->getStorageKind(),
                $tracker->getCategoryCode(),
                $tracker->getProvider(),
                $tracker->getProviderUrl(),
                $tracker->isRequired(),
                $tracker->getOrigin(),
                $tracker->getConfidence(),
                $tracker->isReviewed(),
                $tracker->getSource(),
                new \DateTimeImmutable('2026-10-01T00:00:00Z'),
                $tracker->getPurposePhrase(),
                $tracker->getRetentionPhrase(),
                false,
                in_array($tracker->getPattern(), $this->followingLifetime, true),
                $tracker->getText(0)
            );
        }

        return $rows;
    }
}
