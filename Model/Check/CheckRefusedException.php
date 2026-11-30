<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * An admin request about a storefront check the server refuses: an unknown run or store, or test mode switched off
 *
 * The reason is machine-readable and is what the admin endpoint answers; the message is for the log.
 */
class CheckRefusedException extends \InvalidArgumentException
{
    /** No run is stored under the id, or its store no longer exists */
    public const UNKNOWN_RUN = 'unknown_run';

    /** The store id names no store view */
    public const UNKNOWN_STORE = 'unknown_store';

    /** Test mode is off, so the test window would be an ordinary visit */
    public const TEST_MODE_OFF = 'test_mode_off';

    /**
     * @param string $reason
     */
    public function __construct(private readonly string $reason)
    {
        parent::__construct('The storefront check request is refused: ' . $reason . '.');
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
