<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

use Hryvinskyi\CookieConsent\Api\ConsentStatisticsInterface;

/**
 * Answers the statistics over a range of days, checked before anything is read
 *
 * @phpstan-import-type StatisticsRow from StatisticsRowsInterface
 */
class ConsentStatistics implements ConsentStatisticsInterface
{
    private const DAY_PATTERN = '/^(\d{4})-(\d{2})-(\d{2})$/D';
    private const SECONDS_PER_DAY = 86400;

    /**
     * @param StatisticsRowsInterface $rows
     */
    public function __construct(private readonly StatisticsRowsInterface $rows)
    {
    }

    /**
     * @inheritDoc
     */
    public function decisionsPerDay(string $from, string $to, ?int $storeId = null): array
    {
        $this->checkRange($from, $to);

        return $this->byDay($this->rows->decisions($from, $to, $storeId));
    }

    /**
     * @inheritDoc
     */
    public function grantsPerDay(string $from, string $to, ?int $storeId = null): array
    {
        $this->checkRange($from, $to);

        return $this->byDay($this->rows->grants($from, $to, $storeId));
    }

    /**
     * Refuse a range whose days are not dates, that runs backwards or spans too many days
     *
     * @param string $from
     * @param string $to
     * @return void
     * @throws \InvalidArgumentException
     */
    private function checkRange(string $from, string $to): void
    {
        $span = intdiv($this->dayStart($to) - $this->dayStart($from), self::SECONDS_PER_DAY);
        if ($span < 0) {
            throw new \InvalidArgumentException(
                sprintf('The statistics range from %s to %s runs backwards.', $from, $to)
            );
        }
        if ($span > self::MAX_RANGE_DAYS) {
            throw new \InvalidArgumentException(sprintf(
                'The statistics range from %s to %s spans %d days; at most %d are allowed.',
                $from,
                $to,
                $span,
                self::MAX_RANGE_DAYS
            ));
        }
    }

    /**
     * The unix time of the start of a UTC day
     *
     * @param string $day YYYY-MM-DD
     * @return int
     * @throws \InvalidArgumentException when the text is not a date in that form
     */
    private function dayStart(string $day): int
    {
        if (preg_match(self::DAY_PATTERN, $day, $parts) !== 1
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a day written YYYY-MM-DD.', $day));
        }

        return (int) gmmktime(0, 0, 0, (int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /**
     * Nest the rows by day, then by key
     *
     * @param list<StatisticsRow> $rows
     * @return array<string, array<string, int>>
     */
    private function byDay(array $rows): array
    {
        $byDay = [];
        foreach ($rows as $row) {
            $byDay[$row['day']][$row['key']] = $row['count'];
        }

        return $byDay;
    }
}
