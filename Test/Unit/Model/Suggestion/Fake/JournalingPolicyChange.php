<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;

/**
 * Counts the flushes and notes each in the order of events
 */
class JournalingPolicyChange implements PolicyChangeInterface
{
    /**
     * @var int
     */
    public int $flushes = 0;

    /**
     * @param EventJournal $journal
     */
    public function __construct(private readonly EventJournal $journal)
    {
    }

    public function announce(array $storeIds = []): void
    {
        $this->journal->note('announce');
    }

    public function flush(): void
    {
        ++$this->flushes;
        $this->journal->note('flush');
    }
}
