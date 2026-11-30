<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Psr\Log\LoggerInterface;

/**
 * Collects the announced stores, and on a flush hands them to the steps once
 *
 * "Every store" absorbs any list announced with it. A flush forgets the announcements before the first step runs,
 * so a step that announces again is acted on by the next flush, and a second flush with nothing new does nothing.
 * Every store means every storefront store as they are when the flush runs.
 */
class PolicyChange implements PolicyChangeInterface
{
    /**
     * @var bool
     */
    private bool $everyStore = false;

    /**
     * @var array<int, true>
     */
    private array $storeIds = [];

    /**
     * @param StorefrontStoresInterface $stores
     * @param LoggerInterface $logger
     * @param array<array-key,StepInterface> $steps in the order they run
     */
    public function __construct(
        private readonly StorefrontStoresInterface $stores,
        private readonly LoggerInterface $logger,
        private readonly array $steps = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function announce(array $storeIds = []): void
    {
        if ($storeIds === []) {
            $this->everyStore = true;

            return;
        }
        foreach ($storeIds as $storeId) {
            $this->storeIds[$storeId] = true;
        }
    }

    /**
     * @inheritDoc
     */
    public function flush(): void
    {
        if (!$this->everyStore && $this->storeIds === []) {
            return;
        }
        $storeIds = $this->everyStore ? $this->stores->ids() : array_keys($this->storeIds);
        sort($storeIds);
        $this->everyStore = false;
        $this->storeIds = [];
        if ($storeIds === []) {
            return;
        }

        foreach ($this->steps as $name => $step) {
            try {
                $step->apply($storeIds);
            } catch (\Throwable $e) {
                $this->logger->critical(
                    'A step after a change of the consent policy failed: ' . $name,
                    ['exception' => $e, 'store_ids' => $storeIds]
                );
            }
        }
    }
}
