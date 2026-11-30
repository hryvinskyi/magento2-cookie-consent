<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * How a storefront check run stands
 *
 * Only a running run takes reports. A run that hears nothing for too long is read as timed out; it is never stored
 * as such, so the moment it times out is decided by the clock of whoever reads it.
 */
enum CheckOutcome: string
{
    case Running = 'running';
    case Finished = 'finished';
    case Stopped = 'stopped';
    case TimedOut = 'timed_out';
}
