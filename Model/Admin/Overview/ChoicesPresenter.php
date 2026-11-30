<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Overview;

use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterface;

/**
 * Writes how visitors chose over a period as the Overview page reads it
 *
 * Every number is the read model's, as it counted it: the counts, the whole-percent shares, the basis they rest on.
 * Under the decisions basis "No choice" is 0 and the page leaves it out; the page words the basis, the period and the
 * moment visits started being counted (unix seconds, or null).
 *
 * @phpstan-type SplitShape array{
 *     total: int,
 *     acceptAll: int,
 *     custom: int,
 *     rejectAll: int,
 *     noChoice: int,
 *     acceptAllShare: int,
 *     customShare: int,
 *     rejectAllShare: int,
 *     noChoiceShare: int,
 *     privacySignal: int,
 *     privacySignalShare: int,
 *     hasNumbers: bool
 * }
 * @phpstan-type ChoicesShape array{
 *     days: int,
 *     from: string,
 *     to: string,
 *     storeId: int|null,
 *     basis: string,
 *     countingSince: int|null,
 *     hasNumbers: bool,
 *     split: SplitShape,
 *     categoryBase: int,
 *     categories: list<array{code: string, name: string, granted: int, share: int}>,
 *     buckets: list<array{day: string, lastDay: string, split: SplitShape}>,
 *     stores: list<array{storeId: int, split: SplitShape}>
 * }
 */
class ChoicesPresenter
{
    /**
     * The period's choices
     *
     * @param ChoiceOverviewInterface $overview
     * @return ChoicesShape
     */
    public function present(ChoiceOverviewInterface $overview): array
    {
        return [
            'days' => $overview->getDays(),
            'from' => $overview->getFrom(),
            'to' => $overview->getTo(),
            'storeId' => $overview->getStoreId(),
            'basis' => $overview->getBasis()->value,
            'countingSince' => $overview->getCountingSince(),
            'hasNumbers' => $overview->hasNumbers(),
            'split' => $this->split($overview->getSplit()),
            'categoryBase' => $overview->getCategoryBase(),
            'categories' => array_map(
                static fn (CategoryShareInterface $share): array => [
                    'code' => $share->getCode(),
                    'name' => $share->getName(),
                    'granted' => $share->getGranted(),
                    'share' => $share->getShare(),
                ],
                $overview->getCategoryShares()
            ),
            'buckets' => array_map(
                fn (ChoiceBucketInterface $bucket): array => [
                    'day' => $bucket->getDay(),
                    'lastDay' => $bucket->getLastDay(),
                    'split' => $this->split($bucket->getSplit()),
                ],
                $overview->getBuckets()
            ),
            'stores' => array_map(
                fn (StoreChoiceRowInterface $row): array => [
                    'storeId' => $row->getStoreId(),
                    'split' => $this->split($row->getSplit()),
                ],
                $overview->getStoreRows()
            ),
        ];
    }

    /**
     * One split
     *
     * @param ChoiceSplitInterface $split
     * @return SplitShape
     */
    private function split(ChoiceSplitInterface $split): array
    {
        return [
            'total' => $split->getTotal(),
            'acceptAll' => $split->getAcceptAll(),
            'custom' => $split->getCustom(),
            'rejectAll' => $split->getRejectAll(),
            'noChoice' => $split->getNoChoice(),
            'acceptAllShare' => $split->getAcceptAllShare(),
            'customShare' => $split->getCustomShare(),
            'rejectAllShare' => $split->getRejectAllShare(),
            'noChoiceShare' => $split->getNoChoiceShare(),
            'privacySignal' => $split->getPrivacySignal(),
            'privacySignalShare' => $split->getPrivacySignalShare(),
            'hasNumbers' => $split->hasNumbers(),
        ];
    }
}
