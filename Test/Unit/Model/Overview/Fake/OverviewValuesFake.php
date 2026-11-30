<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Overview\Fake;

use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterface;
use Hryvinskyi\CookieConsent\Model\Overview\CategoryShare;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceBucket;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceOverview;
use Hryvinskyi\CookieConsent\Model\Overview\ChoiceSplit;
use Hryvinskyi\CookieConsent\Model\Overview\OverviewValueFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Overview\StoreChoiceRow;

/**
 * Builds the module's own value classes, as the generated factories do
 */
class OverviewValuesFake implements OverviewValueFactoryInterface
{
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
        return new ChoiceSplit(
            $basis,
            $total,
            $acceptAll,
            $custom,
            $rejectAll,
            $noChoice,
            $acceptAllShare,
            $customShare,
            $rejectAllShare,
            $noChoiceShare,
            $privacySignal,
            $privacySignalShare
        );
    }

    public function bucket(string $day, string $lastDay, ChoiceSplitInterface $split): ChoiceBucketInterface
    {
        return new ChoiceBucket($day, $lastDay, $split);
    }

    public function storeRow(int $storeId, ChoiceSplitInterface $split): StoreChoiceRowInterface
    {
        return new StoreChoiceRow($storeId, $split);
    }

    public function categoryShare(string $code, string $name, int $granted, int $share): CategoryShareInterface
    {
        return new CategoryShare($code, $name, $granted, $share);
    }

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
        return new ChoiceOverview(
            $days,
            $from,
            $to,
            $storeId,
            $countingSince,
            $split,
            $categoryBase,
            $categoryShares,
            $buckets,
            $storeRows
        );
    }
}
