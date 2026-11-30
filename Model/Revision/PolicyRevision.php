<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseInterface;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseResultFactoryInterface;

/**
 * The policy revision over its stored history
 *
 * The current revision is the highest row, and 1 while the history is empty. A plain raise writes one row and
 * returns the number the storage gave it, never one computed here: two raises at the same moment then get two
 * numbers instead of writing the same one. A raise from a seen revision is the one exception: it claims exactly the
 * number after the revision seen, so of two such raises from the same revision only one can write. On an empty
 * history either raise first writes revision 1 as the installation would, so a raise never yields 1.
 *
 * Both raises check the cause, the detail and the limit through the same path, in the same order. Nothing is kept
 * in memory: every call reads the history. A raise that writes announces a policy change for every store, since
 * every store's policy carries the revision; a raise inside a transaction that is rolled back then costs one
 * needless clean, never a stale cache. A call that writes nothing announces nothing.
 */
class PolicyRevision implements PolicyRevisionInterface, RevisionRaiseInterface
{
    /** The revision of a fresh installation */
    public const FIRST = 1;

    /** The highest revision the consent cookie can spell, in nine digits */
    public const LAST = 999999999;

    public const MAX_DETAIL_LENGTH = 255;

    /**
     * @param RevisionHistoryInterface $history
     * @param PolicyChangeInterface $policyChange
     * @param RevisionRaiseResultFactoryInterface $results
     */
    public function __construct(
        private readonly RevisionHistoryInterface $history,
        private readonly PolicyChangeInterface $policyChange,
        private readonly RevisionRaiseResultFactoryInterface $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function current(): int
    {
        return $this->history->highest() ?? self::FIRST;
    }

    /**
     * @inheritDoc
     *
     * The limit is checked before anything is written. A number the storage hands out beyond it — after a gap left
     * by rolled-back raises, or by a raise at the same moment — is removed again before the raise is refused.
     */
    public function raise(RevisionCause $cause, string $detail = ''): int
    {
        $detail = $this->checkedDetail($cause, $detail);
        $highest = $this->history->highest();
        $this->assertBelowLimit($highest ?? self::FIRST);
        $this->writeBaseRow($highest);

        $revision = $this->history->append($cause, $detail);
        if ($revision > self::LAST) {
            $this->history->remove($revision);
            $this->refuse(InvalidRevisionReason::Exhausted);
        }
        $this->policyChange->announce();

        return $revision;
    }

    /**
     * @inheritDoc
     *
     * A claim lost to another call means a row with the next number exists, so the answer is at least that number,
     * also inside a transaction whose reads still show the history as it was when the transaction began.
     */
    public function raiseFrom(int $seen, RevisionCause $cause, string $detail = ''): RevisionRaiseResultInterface
    {
        $detail = $this->checkedDetail($cause, $detail);
        if ($seen < self::FIRST) {
            $this->refuse(InvalidRevisionReason::UnknownRevision);
        }
        $highest = $this->history->highest();
        $current = $highest ?? self::FIRST;
        if ($current > $seen) {
            return $this->results->create($current, false);
        }
        if ($current < $seen) {
            $this->refuse(InvalidRevisionReason::UnknownRevision);
        }
        $this->assertBelowLimit($current);
        $this->writeBaseRow($highest);

        $next = $seen + 1;
        if (!$this->history->claim($next, $cause, $detail)) {
            return $this->results->create(max($next, $this->history->highest() ?? self::FIRST), false);
        }
        $this->policyChange->announce();

        return $this->results->create($next, true);
    }

    /**
     * The trimmed detail, once the cause and the detail are both allowed
     *
     * @param RevisionCause $cause
     * @param string $detail
     * @return string
     * @throws InvalidRevisionException
     */
    private function checkedDetail(RevisionCause $cause, string $detail): string
    {
        $detail = trim($detail);
        if (!$cause->canBeRaised()) {
            $this->refuse(InvalidRevisionReason::Cause);
        }
        if (!$this->isValidDetail($detail)) {
            $this->refuse(InvalidRevisionReason::Detail);
        }

        return $detail;
    }

    /**
     * Refuse a raise from a revision that is the highest the consent cookie can spell
     *
     * @param int $current
     * @return void
     * @throws InvalidRevisionException
     */
    private function assertBelowLimit(int $current): void
    {
        if ($current >= self::LAST) {
            $this->refuse(InvalidRevisionReason::Exhausted);
        }
    }

    /**
     * Write the installation's first row when the history is empty
     *
     * @param int|null $highest the highest stored revision; null when the history is empty
     * @return void
     */
    private function writeBaseRow(?int $highest): void
    {
        if ($highest === null) {
            $this->history->writeOnce(self::FIRST, RevisionCause::Installed, '');
        }
    }

    /**
     * Whether the trimmed detail is UTF-8, no longer than the limit, and free of control characters
     *
     * A control character is any of Unicode's category Cc: C0, DEL and C1.
     *
     * @param string $detail
     * @return bool
     */
    private function isValidDetail(string $detail): bool
    {
        return mb_check_encoding($detail, 'UTF-8')
            && mb_strlen($detail, 'UTF-8') <= self::MAX_DETAIL_LENGTH
            && preg_match('/\p{Cc}/u', $detail) === 0;
    }

    /**
     * Refuse the raise for this reason
     *
     * @param InvalidRevisionReason $reason
     * @return never
     * @throws InvalidRevisionException
     */
    private function refuse(InvalidRevisionReason $reason): never
    {
        throw new InvalidRevisionException($reason);
    }
}
