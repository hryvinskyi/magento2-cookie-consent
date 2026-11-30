<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Psr\Clock\ClockInterface;

/**
 * Reads the store's newest finished run and presents it at the clock's now
 */
class LatestCheck implements LatestCheckInterface
{
    /**
     * @param CheckRunStoreInterface $runs
     * @param StorefrontInterface $storefront
     * @param CheckStatusView $view
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly CheckRunStoreInterface $runs,
        private readonly StorefrontInterface $storefront,
        private readonly CheckStatusView $view,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function latest(int $storeId): ?array
    {
        if (!$this->storefront->exists($storeId)) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE);
        }
        $run = $this->runs->latestFinished($storeId);

        return $run === null ? null : $this->view->present($run, $this->clock->now()->getTimestamp());
    }
}
