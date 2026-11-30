<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Check;

use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\LatestCheckInterface;

/**
 * The newest finished run of each store view it is given: when it finished and what each check found
 */
class LatestCheckFake implements LatestCheckInterface
{
    /**
     * @param array<int, array{finishedAt: int, statuses: list<string>}|null> $runs by store view
     */
    public function __construct(private readonly array $runs)
    {
    }

    public function latest(int $storeId): ?array
    {
        if (!array_key_exists($storeId, $this->runs)) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE);
        }
        $run = $this->runs[$storeId];
        if ($run === null) {
            return null;
        }
        $results = [];
        foreach ($run['statuses'] as $index => $status) {
            $results['check_' . $index] = ['status' => $status, 'reason' => '', 'facts' => [], 'fix' => ''];
        }

        return [
            'run_id' => $storeId * 10,
            'store_id' => $storeId,
            'outcome' => 'finished',
            'stage' => 'finish',
            'step' => 6,
            'steps' => 6,
            'pages' => [],
            'visited' => [],
            'results' => $results,
            'stale' => false,
            'error' => '',
            'created_at' => gmdate('Y-m-d\TH:i:s\Z', $run['finishedAt'] - 60),
            'reported_at' => gmdate('Y-m-d\TH:i:s\Z', $run['finishedAt']),
            'finished_at' => gmdate('Y-m-d\TH:i:s\Z', $run['finishedAt']),
        ];
    }
}
