<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Declaration\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;
use Magento\Framework\App\ResourceConnection;

/**
 * Writes many tracker rows, each with a default text, straight into the tracker tables inside the test's transaction
 *
 * A save through the repository costs a transaction and an announcement per tracker; a test that only needs
 * hundreds of stored trackers to read writes the rows as a save would leave them.
 */
class TrackerRowsWriter
{
    private const PREFIX = '_cc_declaration_bulk_';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Write trackers numbered from $from up to, not including, $to, in the category given, each with a default text
     *
     * @param int $from
     * @param int $to
     * @param string $categoryCode
     * @return void
     */
    public function write(int $from, int $to, string $categoryCode): void
    {
        $connection = $this->resource->getConnection();
        $trackerTable = $this->resource->getTableName(Tracker::TABLE);
        $trackers = [];
        $patterns = [];
        for ($number = $from; $number < $to; ++$number) {
            $patterns[] = self::PREFIX . $number;
            $trackers[] = [
                'pattern' => self::PREFIX . $number,
                'storage_kind' => 'cookie',
                'category_code' => $categoryCode,
                'provider' => 'Provider ' . ($number % 7),
                'provider_url' => '',
                'is_required' => 0,
                'origin' => 'manual',
                'is_reviewed' => 1,
            ];
        }
        if ($trackers === []) {
            return;
        }
        $connection->insertMultiple($trackerTable, $trackers);

        $texts = [];
        $ids = $connection->fetchCol(
            $connection->select()->from($trackerTable, ['tracker_id'])->where('pattern IN (?)', $patterns)
        );
        foreach ($ids as $id) {
            $texts[] = ['tracker_id' => $id, 'store_id' => 0, 'purpose' => 'Counts visits.', 'retention' => '1 year'];
        }
        $connection->insertMultiple($this->resource->getTableName(Tracker::TEXT_TABLE), $texts);
    }
}
