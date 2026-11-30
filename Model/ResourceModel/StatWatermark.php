<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Model\Statistics\WatermarkInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The counting watermark: one row of the watermark table, keyed by the counter's code, on the default connection
 *
 * A claim is two statements in the caller's transaction. The first inserts the row at 0, or, when the key is taken,
 * changes nothing: either way it leaves this transaction holding the row's exclusive lock, and two first runs
 * cannot each create a row, since the second one's insert waits on the first one's key and then finds it. The
 * second statement reads the row with that lock, so it sees what the last transaction to hold the claim committed.
 * The platform's flag storage cannot do this: its code column has no key, so neither its creation nor its lock
 * would be the database's to decide.
 */
class StatWatermark implements WatermarkInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_stat_watermark';

    public const CODE = 'code';
    public const RECORD_ID = 'record_id';

    /** The code of the statistics counter's row */
    public const STATISTICS = 'statistics';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function claim(): int
    {
        $connection = $this->resource->getConnection();
        if ($connection->getTransactionLevel() === 0) {
            throw new \LogicException('The statistics watermark is claimed outside a transaction.');
        }
        $table = $connection->quoteIdentifier($this->table());
        $recordId = $connection->quoteIdentifier(self::RECORD_ID);
        $connection->query(
            sprintf(
                'INSERT INTO %s (%s, %s) VALUES (?, 0) ON DUPLICATE KEY UPDATE %s = %s',
                $table,
                $connection->quoteIdentifier(self::CODE),
                $recordId,
                $recordId,
                $recordId
            ),
            [self::STATISTICS]
        );
        $value = (string) $connection->fetchOne(
            $connection->select()
                ->from($this->table(), [self::RECORD_ID])
                ->where(self::CODE . ' = ?', self::STATISTICS)
                ->forUpdate(true)
        );
        if (!ctype_digit($value)) {
            throw new \UnexpectedValueException('The cookie consent statistics watermark is not a record id.');
        }

        return (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function moveTo(int $recordId): void
    {
        $this->resource->getConnection()->update(
            $this->table(),
            [self::RECORD_ID => $recordId],
            [self::CODE . ' = ?' => self::STATISTICS]
        );
    }

    /**
     * The watermark table's name, with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
