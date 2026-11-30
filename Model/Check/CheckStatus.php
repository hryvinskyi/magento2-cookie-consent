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
 * Reads the run and presents it at the clock's now
 */
class CheckStatus implements CheckStatusInterface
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
    public function status(int $runId): array
    {
        $run = $this->runs->find($runId);
        if ($run === null || !$this->storefront->exists($run->getStoreId())) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_RUN);
        }

        return $this->view->present($run, $this->clock->now()->getTimestamp());
    }
}
