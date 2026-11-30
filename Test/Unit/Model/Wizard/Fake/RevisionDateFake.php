<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\RevisionDateInterface;

/**
 * The dates of a fixed set of revisions, in UTC
 */
class RevisionDateFake implements RevisionDateInterface
{
    /**
     * @param array<int, string> $dates ISO 8601 in UTC, keyed by revision
     */
    public function __construct(private readonly array $dates = [])
    {
    }

    public function raisedAt(int $revision): ?\DateTimeImmutable
    {
        return isset($this->dates[$revision])
            ? new \DateTimeImmutable($this->dates[$revision])
            : null;
    }
}
