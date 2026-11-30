<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;

/**
 * Stands in for the generated factory of the tracker contract: builds a tracker fake from the row data it is given
 *
 * Load it only after GeneratedFactoryStandIn::standInForTrackerFactory() ran. Every array it was handed is kept.
 */
class TrackerInterfaceFactoryFake extends TrackerInterfaceFactory
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $created = [];

    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): TrackerInterface
    {
        $this->created[] = $data;
        $row = is_array($data['data'] ?? null) ? $data['data'] : [];
        $confidence = $row[Tracker::CONFIDENCE] ?? null;

        return new TrackerFake(
            self::text($row, Tracker::PATTERN),
            StorageKind::from(self::text($row, Tracker::STORAGE_KIND)),
            self::text($row, Tracker::CATEGORY_CODE),
            self::text($row, Tracker::PROVIDER),
            self::text($row, Tracker::PROVIDER_URL),
            (bool) ($row[Tracker::IS_REQUIRED] ?? false),
            self::text($row, Tracker::ORIGIN),
            is_float($confidence) || is_int($confidence) ? (float) $confidence : null,
            (bool) ($row[Tracker::IS_REVIEWED] ?? false),
            self::text($row, Tracker::PURPOSE_PHRASE),
            self::text($row, Tracker::RETENTION_PHRASE),
            null,
            self::text($row, Tracker::SOURCE)
        );
    }

    /**
     * @param array<mixed> $row
     */
    private static function text(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        return is_string($value) ? $value : '';
    }
}
