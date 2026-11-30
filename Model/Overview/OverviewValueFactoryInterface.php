<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterface;

/**
 * Creates the values of the choices overview, one kind per method; each refuses what its contract does not allow
 */
interface OverviewValueFactoryInterface
{
    /**
     * A split
     *
     * @param ChoiceBasis $basis
     * @param int $total
     * @param int $acceptAll
     * @param int $custom
     * @param int $rejectAll
     * @param int $noChoice
     * @param int $acceptAllShare
     * @param int $customShare
     * @param int $rejectAllShare
     * @param int $noChoiceShare
     * @param int $privacySignal
     * @param int $privacySignalShare
     * @return ChoiceSplitInterface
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
    ): ChoiceSplitInterface;

    /**
     * A bar of the chart
     *
     * @param string $day YYYY-MM-DD
     * @param string $lastDay YYYY-MM-DD
     * @param ChoiceSplitInterface $split
     * @return ChoiceBucketInterface
     */
    public function bucket(string $day, string $lastDay, ChoiceSplitInterface $split): ChoiceBucketInterface;

    /**
     * A store view's row
     *
     * @param int $storeId
     * @param ChoiceSplitInterface $split
     * @return StoreChoiceRowInterface
     */
    public function storeRow(int $storeId, ChoiceSplitInterface $split): StoreChoiceRowInterface;

    /**
     * A category's share
     *
     * @param string $code
     * @param string $name
     * @param int $granted
     * @param int $share
     * @return CategoryShareInterface
     */
    public function categoryShare(string $code, string $name, int $granted, int $share): CategoryShareInterface;

    /**
     * The choices of a period
     *
     * @param int $days
     * @param string $from
     * @param string $to
     * @param int|null $storeId
     * @param int|null $countingSince
     * @param ChoiceSplitInterface $split
     * @param int $categoryBase
     * @param list<CategoryShareInterface> $categoryShares
     * @param list<ChoiceBucketInterface> $buckets
     * @param list<StoreChoiceRowInterface> $storeRows
     * @return ChoiceOverviewInterface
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
    ): ChoiceOverviewInterface;
}
