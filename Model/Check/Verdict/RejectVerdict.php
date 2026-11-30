<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Verdict;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Check\CheckPlan;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\OptionalNames;

/**
 * After "Reject all", nothing optional is set: on no page the agent visited after it is there a name that needs
 * consent
 *
 * Facts: `pages` (the pages checked) and, when it fails, `names` with `undeclared` among them and `where` (the pages
 * they were still set on). Skipped with `model_notice` where the banner only informs; not run before a page was
 * visited after "Reject all".
 */
class RejectVerdict implements CheckVerdictInterface
{
    public const MODEL_NOTICE = 'model_notice';

    /**
     * @param CheckResults $results
     * @param OptionalNames $optionalNames
     */
    public function __construct(
        private readonly CheckResults $results,
        private readonly OptionalNames $optionalNames
    ) {
    }

    /**
     * @inheritDoc
     */
    public function judge(CheckRun $run): array
    {
        if (ConsentModel::tryFrom($run->getModel()) === ConsentModel::Notice) {
            return $this->results->skipped(self::MODEL_NOTICE);
        }
        $reports = $run->reportsOf(CheckPlan::AFTER_REJECT);
        if ($reports === []) {
            return $this->results->notRun();
        }
        $pages = array_values(array_unique(array_column($reports, 'page')));
        $seen = $this->optionalNames->across($run->getStoreId(), $reports);
        if ($seen['names'] === []) {
            return $this->results->passed(['pages' => $pages]);
        }

        return $this->results->failed([
            'names' => $seen['names'],
            'undeclared' => $seen['undeclared'],
            'where' => $seen['pages'],
            'pages' => $pages,
        ]);
    }
}
