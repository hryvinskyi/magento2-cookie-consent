<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\ObservationCountsInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListQueryFactoryInterface;

/**
 * One page of a tab of the inbox, and how many observations each tab and the filter of names set without consent
 * hold, as the Observed page reads them
 *
 * A page is `{"rows": [row], "total", "more"}` in the tab's own order, `total` counting every row the tab holds that
 * matches the search and the filter. The counts are `{"waiting", "declared", "ignored", "flagged"}`, `flagged` the
 * waiting names set without consent in the last seven days, which the filter chip shows. Every write of the page
 * answers the counts after it, so the tabs and the chip never show a number the write changed.
 *
 * @phpstan-import-type Row from ObservationRowPresenter
 * @phpstan-type Listing array{rows: list<Row>, total: int, more: bool}
 * @phpstan-type Counts array{waiting: int, declared: int, ignored: int, flagged: int}
 */
class ObservedListing
{
    /** The rows a count of the filter reads: only its total is needed */
    private const COUNT_ONLY = 1;

    /**
     * @param ObservationListInterface $list
     * @param ObservationCountsInterface $counts
     * @param ObservationListQueryFactoryInterface $queries
     * @param ObservationRowPresenter $rows
     */
    public function __construct(
        private readonly ObservationListInterface $list,
        private readonly ObservationCountsInterface $counts,
        private readonly ObservationListQueryFactoryInterface $queries,
        private readonly ObservationRowPresenter $rows
    ) {
    }

    /**
     * The page the query asks for, with the counts
     *
     * @param ObservationListQueryInterface $query
     * @return array{listing: Listing, counts: Counts}
     */
    public function page(ObservationListQueryInterface $query): array
    {
        return ['listing' => $this->listing($query), 'counts' => $this->counts()];
    }

    /**
     * The page the query asks for
     *
     * @param ObservationListQueryInterface $query
     * @return Listing
     */
    public function listing(ObservationListQueryInterface $query): array
    {
        $page = $this->list->list($query);

        return [
            'rows' => array_map(
                fn (ObservationListRowInterface $row): array => $this->rows->row($row),
                $page->getRows()
            ),
            'total' => $page->getTotal(),
            'more' => $page->hasMore(),
        ];
    }

    /**
     * How many observations each tab holds, and how many waiting ones were set without consent
     *
     * @return Counts
     */
    public function counts(): array
    {
        $flagged = $this->list->list(
            $this->queries->create(ObservationStatus::Waiting, '', 0, self::COUNT_ONLY, true)
        );

        return [
            'waiting' => $this->counts->waiting(),
            'declared' => $this->counts->declared(),
            'ignored' => $this->counts->ignored(),
            'flagged' => $flagged->getTotal(),
        ];
    }
}
