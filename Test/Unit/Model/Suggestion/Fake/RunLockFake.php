<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Model\Suggestion\RunLockInterface;

/**
 * A lock another run may hold, that counts how often it was asked for and given back
 */
class RunLockFake implements RunLockInterface
{
    /**
     * @var int
     */
    public int $acquired = 0;

    /**
     * @var int
     */
    public int $released = 0;

    /**
     * @param bool $heldElsewhere whether another run holds it
     * @param EventJournal|null $journal where the order of events is noted
     */
    public function __construct(public bool $heldElsewhere = false, public ?EventJournal $journal = null)
    {
    }

    public function acquire(): bool
    {
        $this->journal?->note('lock');
        if ($this->heldElsewhere) {
            return false;
        }
        ++$this->acquired;

        return true;
    }

    public function release(): void
    {
        $this->journal?->note('unlock');
        ++$this->released;
    }
}
