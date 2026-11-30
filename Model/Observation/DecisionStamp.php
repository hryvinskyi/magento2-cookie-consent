<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * Who decided an observation, and when: what a declaration, an ignore or a review writes onto the observation's row
 *
 * The actor is an admin user's name, or empty when no person is named: a declaration the advising run made, or an
 * act through a contract that takes no name. A name is at most 40 characters of UTF-8 without control characters,
 * the length of an admin user name; the time is unix seconds. Refused at construction otherwise: a stamp the row
 * cannot hold is never made.
 */
class DecisionStamp
{
    public const MAX_ACTOR_LENGTH = 40;

    /**
     * @param string $actor
     * @param int $decidedAt
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $actor,
        private readonly int $decidedAt
    ) {
        if (!mb_check_encoding($actor, 'UTF-8')
            || mb_strlen($actor, 'UTF-8') > self::MAX_ACTOR_LENGTH
            || preg_match('/[\x00-\x1F\x7F]/', $actor) === 1
        ) {
            throw new \InvalidArgumentException(
                'A decision is stamped with a name of at most ' . self::MAX_ACTOR_LENGTH
                    . ' characters without control characters.'
            );
        }
        if ($decidedAt < 0) {
            throw new \InvalidArgumentException('A decision is stamped with a time of 0 or more unix seconds.');
        }
    }

    /**
     * The admin user's name; empty when no person is named
     *
     * @return string
     */
    public function getActor(): string
    {
        return $this->actor;
    }

    /**
     * When it was decided, in unix seconds
     *
     * @return int
     */
    public function getDecidedAt(): int
    {
        return $this->decidedAt;
    }
}
