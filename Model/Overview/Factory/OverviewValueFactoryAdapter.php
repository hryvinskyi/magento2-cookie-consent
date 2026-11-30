<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview\Factory;

use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Overview\OverviewValueFactoryInterface;

/**
 * Delegates each value to the generated factory of its contract
 */
class OverviewValueFactoryAdapter implements OverviewValueFactoryInterface
{
    /**
     * @param ChoiceSplitInterfaceFactory $splits
     * @param ChoiceBucketInterfaceFactory $buckets
     * @param StoreChoiceRowInterfaceFactory $storeRows
     * @param CategoryShareInterfaceFactory $categoryShares
     * @param ChoiceOverviewInterfaceFactory $overviews
     */
    public function __construct(
        private readonly ChoiceSplitInterfaceFactory $splits,
        private readonly ChoiceBucketInterfaceFactory $buckets,
        private readonly StoreChoiceRowInterfaceFactory $storeRows,
        private readonly CategoryShareInterfaceFactory $categoryShares,
        private readonly ChoiceOverviewInterfaceFactory $overviews
    ) {
    }

    /**
     * @inheritDoc
     */
    public function split(
        ChoiceBasis $basis,
        int $total,
        int $acceptAll,
        int $custom,
        int $rejectAll,
        int $noChoice,
        int $acceptAllShare,
        int $customShare,
        int $rejectAllShare,
        int $noChoiceShare,
        int $privacySignal,
        int $privacySignalShare
    ): ChoiceSplitInterface {
        return $this->splits->create([
            'basis' => $basis,
            'total' => $total,
            'acceptAll' => $acceptAll,
            'custom' => $custom,
            'rejectAll' => $rejectAll,
            'noChoice' => $noChoice,
            'acceptAllShare' => $acceptAllShare,
            'customShare' => $customShare,
            'rejectAllShare' => $rejectAllShare,
            'noChoiceShare' => $noChoiceShare,
            'privacySignal' => $privacySignal,
            'privacySignalShare' => $privacySignalShare,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function bucket(string $day, string $lastDay, ChoiceSplitInterface $split): ChoiceBucketInterface
    {
        return $this->buckets->create(['day' => $day, 'lastDay' => $lastDay, 'split' => $split]);
    }

    /**
     * @inheritDoc
     */
    public function storeRow(int $storeId, ChoiceSplitInterface $split): StoreChoiceRowInterface
    {
        return $this->storeRows->create(['storeId' => $storeId, 'split' => $split]);
    }

    /**
     * @inheritDoc
     */
    public function categoryShare(string $code, string $name, int $granted, int $share): CategoryShareInterface
    {
        return $this->categoryShares->create([
            'code' => $code,
            'name' => $name,
            'granted' => $granted,
            'share' => $share,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function overview(
        int $days,
        string $from,
        string $to,
        ?int $storeId,
        ?int $countingSince,
        ChoiceSplitInterface $split,
        int $categoryBase,
        array $categoryShares,
        array $buckets,
        array $storeRows
    ): ChoiceOverviewInterface {
        return $this->overviews->create([
            'days' => $days,
            'from' => $from,
            'to' => $to,
            'storeId' => $storeId,
            'countingSince' => $countingSince,
            'split' => $split,
            'categoryBase' => $categoryBase,
            'categoryShares' => $categoryShares,
            'buckets' => $buckets,
            'storeRows' => $storeRows,
        ]);
    }
}
