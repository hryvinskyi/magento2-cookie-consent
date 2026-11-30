<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionHistoryInterface;

/**
 * A revision history in memory that hands out numbers as an identity column does
 *
 * The next number is above every number handed out before and above every stored row; a number is never handed
 * out twice, also after its row was removed. A claim stores a row under its exact number unless one exists; a test
 * can make another caller win the claim of a number first.
 */
class RevisionHistoryFake implements RevisionHistoryInterface
{
    /**
     * @var array<int, array{cause: RevisionCause, detail: string}>
     */
    public array $rows = [];

    /**
     * Numbers another caller claims at the moment this history is asked to claim them
     *
     * @var list<int>
     */
    public array $claimedByOthers = [];

    /**
     * When each row was written, in unix seconds
     *
     * @var array<int, int>
     */
    public array $writtenAt = [];

    /**
     * @param int $nextNumber the number the next append is given, unless a stored row is higher
     */
    public function __construct(private int $nextNumber = 1)
    {
    }

    /**
     * A history holding these revisions, each written by a manual raise
     *
     * @param list<int> $revisions
     */
    public static function holding(array $revisions, int $nextNumber = 1): self
    {
        $history = new self($nextNumber);
        foreach ($revisions as $revision) {
            $history->writeOnce($revision, RevisionCause::Manual, '');
        }

        return $history;
    }

    public function highest(): ?int
    {
        return $this->rows === [] ? null : max(array_keys($this->rows));
    }

    public function writeOnce(int $revision, RevisionCause $cause, string $detail): void
    {
        $this->rows[$revision] ??= ['cause' => $cause, 'detail' => $detail];
        $this->nextNumber = max($this->nextNumber, $revision + 1);
    }

    public function claim(int $revision, RevisionCause $cause, string $detail): bool
    {
        if (in_array($revision, $this->claimedByOthers, true)) {
            $this->writeOnce($revision, RevisionCause::Manual, 'another caller');
        }
        if (isset($this->rows[$revision])) {
            return false;
        }
        $this->writeOnce($revision, $cause, $detail);

        return true;
    }

    public function raisedAt(int $revision): ?int
    {
        return isset($this->rows[$revision]) ? ($this->writtenAt[$revision] ?? 0) : null;
    }

    public function append(RevisionCause $cause, string $detail): int
    {
        $revision = max($this->nextNumber, ($this->highest() ?? 0) + 1);
        $this->rows[$revision] = ['cause' => $cause, 'detail' => $detail];
        $this->nextNumber = $revision + 1;

        return $revision;
    }

    public function remove(int $revision): void
    {
        unset($this->rows[$revision]);
    }
}
