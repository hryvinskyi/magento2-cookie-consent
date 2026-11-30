<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;

/**
 * An inbox list query, refused at construction unless the offset is 0 or more and the limit 1 to MAX_LIMIT
 *
 * The search is kept trimmed, so a search of spaces lists every observation of the tab.
 */
class ObservationListQuery implements ObservationListQueryInterface
{
    /**
     * @var string
     */
    private readonly string $search;

    /**
     * @param ObservationStatus $tab
     * @param string $search
     * @param int $offset
     * @param int $limit
     * @param bool $flaggedOnly
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly ObservationStatus $tab,
        string $search = '',
        private readonly int $offset = 0,
        private readonly int $limit = self::DEFAULT_LIMIT,
        private readonly bool $flaggedOnly = false
    ) {
        if ($offset < 0) {
            throw new \InvalidArgumentException('An inbox page starts at an offset of 0 or more.');
        }
        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new \InvalidArgumentException('An inbox page holds 1 to ' . self::MAX_LIMIT . ' rows.');
        }
        $this->search = trim($search);
    }

    /**
     * @inheritDoc
     */
    public function getTab(): ObservationStatus
    {
        return $this->tab;
    }

    /**
     * @inheritDoc
     */
    public function getSearch(): string
    {
        return $this->search;
    }

    /**
     * @inheritDoc
     */
    public function isFlaggedOnly(): bool
    {
        return $this->flaggedOnly;
    }

    /**
     * @inheritDoc
     */
    public function getOffset(): int
    {
        return $this->offset;
    }

    /**
     * @inheritDoc
     */
    public function getLimit(): int
    {
        return $this->limit;
    }
}
