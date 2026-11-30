<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRules;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Trackers held in memory that every save is judged by the real tracker rules, as the repository does
 *
 * What it hands out is a copy, so a change made to it is stored only by saving it, and the rules see the stored
 * row to compare with. The stores are 0, 1 and 2; the categories are the essential `necessary`, `statistics` and
 * `marketing`.
 */
class RuleCheckedTrackerRepositoryFake implements TrackerRepositoryInterface
{
    /**
     * @var array<int, TrackerFake>
     */
    public array $stored = [];

    /**
     * @var list<int>
     */
    public array $deleted = [];

    /**
     * @var int
     */
    private int $nextId = 1;

    /**
     * Hold a tracker as already stored
     */
    public function hold(TrackerFake $tracker): TrackerFake
    {
        $tracker->id ??= $this->nextId++;
        $this->stored[$tracker->id] = clone $tracker;

        return $tracker;
    }

    public function save(TrackerInterface $tracker): TrackerInterface
    {
        if (!$tracker instanceof TrackerFake) {
            throw new \LogicException('The fake stores only tracker fakes.');
        }
        $stored = $tracker->id === null ? null : ($this->stored[$tracker->id] ?? null);
        (new TrackerRules(new TrackerPatternFactoryFake(), new CategoryCodeGrammar()))->assertSavable(
            $tracker,
            $stored,
            $this->patternTaken($tracker),
            [
                CategoryFake::shipped('necessary', true),
                CategoryFake::shipped('statistics'),
                CategoryFake::shipped('marketing'),
            ],
            [0, 1, 2]
        );

        return $this->hold($tracker);
    }

    public function getById(int $id): TrackerInterface
    {
        $tracker = $this->stored[$id] ?? throw new NoSuchEntityException(__('No tracker %1.', $id));

        return clone $tracker;
    }

    public function find(StorageKind $kind, string $pattern): ?TrackerInterface
    {
        foreach ($this->stored as $tracker) {
            if ($tracker->getStorageKind() === $kind && $tracker->getPattern() === $pattern) {
                return clone $tracker;
            }
        }

        return null;
    }

    public function deleteById(int $id): void
    {
        $tracker = $this->getById($id);
        (new TrackerRules(new TrackerPatternFactoryFake(), new CategoryCodeGrammar()))->assertDeletable($tracker);
        unset($this->stored[$id]);
        $this->deleted[] = $id;
    }

    /**
     * Whether another stored tracker of the same kind has the pattern
     */
    private function patternTaken(TrackerFake $tracker): bool
    {
        foreach ($this->stored as $other) {
            $same = $other->getStorageKind() === $tracker->getStorageKind()
                && $other->getPattern() === $tracker->getPattern();
            if ($same && $other->id !== $tracker->id) {
                return true;
            }
        }

        return false;
    }
}
