<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Stops a storefront check run
 *
 * @phpstan-import-type CheckStatusShape from CheckStatusView
 */
interface StopCheckInterface
{
    /**
     * Mark the run stopped, with the results of what it saw
     *
     * A run that ended stays as it ended. Later reports are refused.
     *
     * @param int $runId
     * @return CheckStatusShape the run as it stands after
     * @throws CheckRefusedException no run is stored under the id, or its store view no longer exists
     */
    public function stop(int $runId): array;
}
