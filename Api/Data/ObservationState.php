<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The consent in force when a visitor's browser found an observed name, as that browser says
 *
 * The browser decides it when it reads its storage, from the decision it holds at that moment; the server never
 * infers it. The states rank from worst to best: a name set before any choice is worse than one still set after a
 * refusal, which is worse than one set after something was allowed. A name is flagged when it was seen in one of the
 * two worse states — set without consent.
 *
 * @api
 */
enum ObservationState: string
{
    /** No decision was in force: the visitor had not chosen yet */
    case Before = 'before';

    /**
     * A decision was in force that grants no optional category: "Reject all", a privacy signal, a withdrawal, or an
     * own choice of nothing
     */
    case Refused = 'refused';

    /** A decision was in force that grants at least one optional category */
    case Allowed = 'allowed';

    /** Not said: a browser running an older script, or a sighting the server made itself */
    case Unknown = '';

    /**
     * Its rank, from 0 for the worst; unknown ranks last, below allowed
     *
     * @return int
     */
    public function severity(): int
    {
        return match ($this) {
            self::Before => 0,
            self::Refused => 1,
            self::Allowed => 2,
            self::Unknown => 3,
        };
    }

    /**
     * Whether a name seen in this state was set without consent
     *
     * @return bool
     */
    public function isFlag(): bool
    {
        return $this->severity() < self::Allowed->severity();
    }

    /**
     * The worse of this state and another; this one on a tie
     *
     * @param ObservationState $other
     * @return ObservationState
     */
    public function worse(ObservationState $other): ObservationState
    {
        return $other->severity() < $this->severity() ? $other : $this;
    }
}
