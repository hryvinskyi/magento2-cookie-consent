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
 * A policy revision with the moment it began, as the admin pages show it:
 * `{"current": 4, "since": "2026-09-02T08:15:00Z"}`
 *
 * `since` is when the revision was written to the history, as ISO 8601 in UTC (the history's dates are UTC), or null
 * when the history holds no row for it.
 */
class RevisionSince
{
    private const UTC_ISO_8601 = 'Y-m-d\TH:i:s\Z';

    /**
     * @param RevisionDateInterface $revisionDate
     */
    public function __construct(private readonly RevisionDateInterface $revisionDate)
    {
    }

    /**
     * A revision with the moment it began
     *
     * @param int $revision
     * @return array{current: int, since: string|null}
     */
    public function of(int $revision): array
    {
        $raisedAt = $this->revisionDate->raisedAt($revision);

        return [
            'current' => $revision,
            'since' => $raisedAt?->format(self::UTC_ISO_8601),
        ];
    }
}
