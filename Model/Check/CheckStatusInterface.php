<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Where a storefront check run stands
 *
 * @phpstan-import-type CheckStatusShape from CheckStatusView
 */
interface CheckStatusInterface
{
    /**
     * The run's stage, outcome, results so far, whether it is stale, and its times
     *
     * @param int $runId
     * @return CheckStatusShape
     * @throws CheckRefusedException no run is stored under the id, or its store view no longer exists
     */
    public function status(int $runId): array;
}
