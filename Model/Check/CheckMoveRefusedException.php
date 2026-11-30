<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * A run refused a move its state does not allow: a report to a run that no longer runs, a report of a stage other
 * than the one the run waits for, or one report more than a run takes
 *
 * The reason is machine-readable: `closed`, `out_of_order` or `limit`. The message is for the log.
 */
class CheckMoveRefusedException extends \DomainException
{
    public const CLOSED = 'closed';
    public const OUT_OF_ORDER = 'out_of_order';
    public const LIMIT = 'limit';

    /**
     * @param string $reason
     */
    public function __construct(private readonly string $reason)
    {
        parent::__construct('The storefront check run refused the move: ' . $reason . '.');
    }

    /**
     * The machine-readable reason
     *
     * @return string
     */
    public function getReason(): string
    {
        return $this->reason;
    }
}
