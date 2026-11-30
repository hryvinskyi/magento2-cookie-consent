<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseInterface;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionRaiseResult;

/**
 * A revision the test sets, which keeps every raise it is asked for
 *
 * A raise from a seen revision raises only while the seen revision is the current one; the test can make another
 * save raise the revision between the read and the raise.
 */
class RecordingPolicyRevision implements PolicyRevisionInterface, RevisionRaiseInterface
{
    /**
     * The cause of each raise that wrote, in order
     *
     * @var list<RevisionCause>
     */
    public array $raises = [];

    /**
     * The revision each raise from a seen revision was asked to start from, in order
     *
     * @var list<int>
     */
    public array $seen = [];

    /**
     * @var bool whether another save raises the revision once, right before the next raise from a seen revision
     */
    public bool $raisedMeanwhile = false;

    /**
     * @param int $revision the current revision
     * @param bool $exhausted whether a raise is refused because no higher number is left
     */
    public function __construct(
        public int $revision,
        public bool $exhausted = false
    ) {
    }

    public function current(): int
    {
        return $this->revision;
    }

    public function raise(RevisionCause $cause, string $detail = ''): int
    {
        if ($this->exhausted) {
            throw new InvalidRevisionException(InvalidRevisionReason::Exhausted);
        }
        $this->raises[] = $cause;
        ++$this->revision;

        return $this->revision;
    }

    public function raiseFrom(int $seen, RevisionCause $cause, string $detail = ''): RevisionRaiseResultInterface
    {
        $this->seen[] = $seen;
        if ($this->raisedMeanwhile) {
            $this->raisedMeanwhile = false;
            ++$this->revision;
        }
        if ($this->revision > $seen) {
            return new RevisionRaiseResult($this->revision, false);
        }
        if ($this->exhausted) {
            throw new InvalidRevisionException(InvalidRevisionReason::Exhausted);
        }
        $this->raises[] = $cause;
        $this->revision = $seen + 1;

        return new RevisionRaiseResult($this->revision, true);
    }
}
