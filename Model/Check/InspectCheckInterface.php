<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * The server's own look at a run's pages, as a fresh visitor in test mode
 *
 * Asked by the admin page right after the start, beside the test window, so the window never waits for it.
 *
 * @phpstan-import-type CheckServerPage from CheckRun
 */
interface InspectCheckInterface
{
    /**
     * Fetch the run's pages, keep what they hold on the run and answer it
     *
     * For each page: whether it was reached (and if not, why), its status, where it redirects to, whether the
     * consent runtime and its settings element are on it, the cookies it sets by name with whether each is
     * `HttpOnly`, and how many gated scripts and embeds its HTML holds. A page that is not reached fails nothing.
     *
     * @param int $runId
     * @return array{run_id: int, pages: list<CheckServerPage>}
     * @throws CheckRefusedException no run is stored under the id
     */
    public function inspect(int $runId): array;
}
