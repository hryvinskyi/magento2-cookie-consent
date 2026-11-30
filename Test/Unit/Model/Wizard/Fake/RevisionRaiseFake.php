<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseInterface;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionRaiseResult;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;

/**
 * Raises the revision only from the current one, as the compare-and-raise does; keeps every call
 */
class RevisionRaiseFake implements RevisionRaiseInterface
{
    /**
     * @var list<array{0: int, 1: RevisionCause}>
     */
    public array $calls = [];

    public function __construct(
        private readonly PolicyRevisionFake $revision,
        private readonly int $highest = 999999999
    ) {
    }

    public function raiseFrom(int $seen, RevisionCause $cause, string $detail = ''): RevisionRaiseResultInterface
    {
        $this->calls[] = [$seen, $cause];
        $current = $this->revision->current();
        if ($seen < 1 || $seen > $current) {
            throw new InvalidRevisionException(InvalidRevisionReason::UnknownRevision);
        }
        if ($seen < $current) {
            return new RevisionRaiseResult($current, false);
        }
        if ($current >= $this->highest) {
            throw new InvalidRevisionException(InvalidRevisionReason::Exhausted);
        }

        return new RevisionRaiseResult($this->revision->raise($cause), true);
    }
}
