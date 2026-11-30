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
 * After "Accept all", held-back scripts start: no gated script or embed is still held back on the page
 *
 * Facts: `scripts` and `embeds` (how many were held back before and started), and `held` (whether anything was held
 * back at all, so "nothing is held back" can be said). When it fails, `categories` names the category codes whose
 * gated elements stayed held back. Not run before "Accept all" was pressed.
 */
class AcceptVerdict implements CheckVerdictInterface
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
        $reports = $run->reportsOf(CheckPlan::ACCEPT);
        $report = end($reports);
        if ($report === false) {
            return $this->results->notRun();
        }
        $before = $report['gated']['before'];
        $after = $report['gated']['after'];
        $heldScripts = array_sum($before['scripts']);
        $heldEmbeds = array_sum($before['embeds']);
        $stayed = [];
        foreach ([$after['scripts'], $after['embeds']] as $counts) {
            foreach ($counts as $code => $count) {
                if ($count > 0) {
                    $stayed[$code] = $code;
                }
            }
        }
        $facts = [
            'scripts' => max(0, $heldScripts - array_sum($after['scripts'])),
            'embeds' => max(0, $heldEmbeds - array_sum($after['embeds'])),
            'held' => $heldScripts + $heldEmbeds > 0,
        ];
        if ($stayed !== []) {
            return $this->results->failed([...$facts, 'categories' => array_values($stayed)]);
        }

        return $this->results->passed($facts);
    }
}
