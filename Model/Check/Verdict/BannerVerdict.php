<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Verdict;

use Hryvinskyi\CookieConsent\Model\Check\CheckPlan;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;

/**
 * The banner appears on a first visit: the agent saw it on every page it visited before a choice, and the server's
 * own fetch found the consent runtime and its settings on every page it reached
 *
 * Facts: `pages` (the pages checked) and, when it fails, `missing` (the pages without the banner or the runtime).
 * Not run while neither the agent nor the server has looked at a page.
 */
class BannerVerdict implements CheckVerdictInterface
{
    /**
     * @param CheckResults $results
     */
    public function __construct(private readonly CheckResults $results)
    {
    }

    /**
     * @inheritDoc
     */
    public function judge(CheckRun $run): array
    {
        $pages = [];
        $missing = [];
        foreach ($run->reportsOf(CheckPlan::BEFORE) as $report) {
            $pages[$report['page']] = $report['page'];
            if (!$report['banner']) {
                $missing[$report['page']] = $report['page'];
            }
        }
        foreach ($run->getServerPages() as $page) {
            if (!$page['reached']) {
                continue;
            }
            $pages[$page['page']] = $page['page'];
            if (!$page['runtime'] || !$page['settings']) {
                $missing[$page['page']] = $page['page'];
            }
        }
        if ($pages === []) {
            return $this->results->notRun();
        }
        if ($missing !== []) {
            return $this->results->failed(['pages' => array_values($pages), 'missing' => array_values($missing)]);
        }

        return $this->results->passed(['pages' => array_values($pages)]);
    }
}
