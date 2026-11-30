<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;
use Hryvinskyi\CookieConsent\Model\Record\PagePath;
use Hryvinskyi\CookieConsent\Model\Statistics\SampleWeight;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Counts a checked rule hit report on today's UTC day, weighed by what the browser sample says when it arrives
 *
 * - Each distinct rule id adds the weight to the rule's hits of the day and store view, once however many addresses
 *   the report names for it: a hit is a rule in a session, not an element.
 * - Each distinct pair of a rule and a non-empty address counts the address for the rule, with the page when the
 *   path is a page path as a record keeps one — a query string or a fragment never reaches storage.
 * - The first report of a session adds the weight to the store view's count of reporting sessions, whatever its
 *   hits were.
 *
 * Ids that name no stored rule are dropped by the statements themselves. A failure is logged with the exception's
 * class, code and place only — never its message, which could quote a reported address.
 *
 * @phpstan-import-type HitEntry from HitEntries
 */
class HitCounter implements HitCounterInterface
{
    private const DAY_FORMAT = 'Y-m-d';

    /**
     * @param SampleWeight $weights
     * @param PagePath $pagePath
     * @param HitCountsInterface $counts
     * @param ClockInterface $clock
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly SampleWeight $weights,
        private readonly PagePath $pagePath,
        private readonly HitCountsInterface $counts,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function count(int $storeId, array $entries, string $path, bool $first, float $sample): void
    {
        try {
            $this->record($storeId, $entries, $path, $first, $sample);
        } catch (\Throwable $e) {
            $this->logger->error(
                'A report of rule hits could not be counted.',
                ['exception_class' => $e::class, 'code' => $e->getCode(), 'at' => $e->getFile() . ':' . $e->getLine()]
            );
        }
    }

    /**
     * Count the report
     *
     * @param int $storeId
     * @param list<HitEntry> $entries
     * @param string $path
     * @param bool $first
     * @param float $sample
     * @return void
     */
    private function record(int $storeId, array $entries, string $path, bool $first, float $sample): void
    {
        $weight = $this->weights->weight($sample);
        $day = gmdate(self::DAY_FORMAT, $this->clock->now()->getTimestamp());

        $ruleIds = array_values(array_unique(array_column($entries, 'rule')));
        if ($ruleIds !== []) {
            $this->counts->addHits($day, $storeId, $ruleIds, $weight);
        }

        $page = $this->pagePath->isValid($path) ? $path : '';
        foreach ($this->addresses($entries) as $entry) {
            $this->counts->addSeen(
                $entry['rule'],
                $entry['address'],
                $page,
                $day,
                $weight,
                SeenAddressInterface::MAX_ADDRESSES,
                SeenAddressInterface::MAX_PATHS
            );
        }

        if ($first) {
            $this->counts->addReport($day, $storeId, $weight);
        }
    }

    /**
     * The distinct pairs of a rule and an address, without the entries that name no address
     *
     * @param list<HitEntry> $entries
     * @return list<HitEntry>
     */
    private function addresses(array $entries): array
    {
        $distinct = [];
        foreach ($entries as $entry) {
            if ($entry['address'] !== '') {
                $distinct[$entry['rule'] . ' ' . $entry['address']] = $entry;
            }
        }

        return array_values($distinct);
    }
}
