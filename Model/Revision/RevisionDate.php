<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Revision;

use Hryvinskyi\CookieConsent\Api\RevisionDateInterface;

/**
 * A revision's date, read from the history in one query
 *
 * The history answers in unix seconds; the date is made from the "@seconds" form, which is always UTC.
 */
class RevisionDate implements RevisionDateInterface
{
    /**
     * @param RevisionHistoryInterface $history
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly RevisionHistoryInterface $history,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     */
    public function raisedAt(int $revision): ?\DateTimeImmutable
    {
        $seconds = $this->history->raisedAt($revision);

        return $seconds === null ? null : $this->dates->create(['datetime' => '@' . $seconds]);
    }
}
