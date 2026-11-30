<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Model\Check\LatestCheckInterface;
use Hryvinskyi\CookieConsent\Model\Check\ResultStatus;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;

/**
 * Reads the newest finished run of each store view asked about through the check's own latest-run read
 *
 * @phpstan-import-type NewestCheck from CheckRecencyInterface
 */
class CheckRecency implements CheckRecencyInterface
{
    /** The outcomes of a check that keep a run from passing */
    private const NOT_PASSING = [ResultStatus::Failed->value, ResultStatus::NotRun->value];

    /**
     * @param LatestCheckInterface $latestCheck
     * @param StorefrontStoresInterface $storefrontStores
     */
    public function __construct(
        private readonly LatestCheckInterface $latestCheck,
        private readonly StorefrontStoresInterface $storefrontStores
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException for a store view that does not exist
     */
    public function newest(?int $storeId): ?array
    {
        $newest = null;
        foreach ($storeId === null ? $this->storefrontStores->ids() : [$storeId] as $id) {
            $run = $this->latestCheck->latest($id);
            $finishedAt = $run === null || $run['finished_at'] === null ? false : strtotime($run['finished_at']);
            if ($run === null || $finishedAt === false || ($newest !== null && $finishedAt <= $newest['finishedAt'])) {
                continue;
            }
            $statuses = array_column($run['results'], 'status');
            $newest = [
                'finishedAt' => $finishedAt,
                'passed' => $statuses !== [] && array_intersect($statuses, self::NOT_PASSING) === [],
            ];
        }

        return $newest;
    }
}
