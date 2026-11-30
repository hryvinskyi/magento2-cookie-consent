<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;

/**
 * One page of the inbox, as the list assembled it
 */
class ObservationListPage implements ObservationListPageInterface
{
    /**
     * @param list<ObservationListRowInterface> $rows
     * @param int $total
     * @param bool $more
     */
    public function __construct(
        private readonly array $rows,
        private readonly int $total,
        private readonly bool $more
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getRows(): array
    {
        return $this->rows;
    }

    /**
     * @inheritDoc
     */
    public function getTotal(): int
    {
        return $this->total;
    }

    /**
     * @inheritDoc
     */
    public function hasMore(): bool
    {
        return $this->more;
    }
}
