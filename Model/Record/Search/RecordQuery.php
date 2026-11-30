<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Search;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;

/**
 * A record search query, refused at construction unless every value is in its range
 *
 * The limit is 1 to 50, the times 0 or more, the store id 0 to 65 535, the cursor 1 or more. The values a query
 * may leave out come last with their defaults, the method last of all.
 */
class RecordQuery implements RecordQueryInterface
{
    private const MAX_STORE_ID = 65535;

    /**
     * @param int $limit
     * @param bool $includeTest
     * @param int|null $from
     * @param int|null $to
     * @param int|null $storeId
     * @param int|null $before
     * @param DecisionMethod|null $method
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly int $limit,
        private readonly bool $includeTest = false,
        private readonly ?int $from = null,
        private readonly ?int $to = null,
        private readonly ?int $storeId = null,
        private readonly ?int $before = null,
        private readonly ?DecisionMethod $method = null
    ) {
        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new \InvalidArgumentException('A record page holds 1 to ' . self::MAX_LIMIT . ' records.');
        }
        if (($from !== null && $from < 0) || ($to !== null && $to < 0)) {
            throw new \InvalidArgumentException('A record search period is bounded by unix seconds of 0 or more.');
        }
        if ($storeId !== null && ($storeId < 0 || $storeId > self::MAX_STORE_ID)) {
            throw new \InvalidArgumentException('A store id is 0 to ' . self::MAX_STORE_ID . '.');
        }
        if ($before !== null && $before < 1) {
            throw new \InvalidArgumentException('A record search cursor is 1 or more.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getFrom(): ?int
    {
        return $this->from;
    }

    /**
     * @inheritDoc
     */
    public function getTo(): ?int
    {
        return $this->to;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): ?int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getMethod(): ?DecisionMethod
    {
        return $this->method;
    }

    /**
     * @inheritDoc
     */
    public function includesTest(): bool
    {
        return $this->includeTest;
    }

    /**
     * @inheritDoc
     */
    public function getBefore(): ?int
    {
        return $this->before;
    }

    /**
     * @inheritDoc
     */
    public function getLimit(): int
    {
        return $this->limit;
    }
}
