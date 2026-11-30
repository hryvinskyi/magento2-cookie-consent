<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationReportInterface;
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Statistics\SampleWeight;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Counts a browser's report in at most three statements: the day counts, the page counts, the session count
 *
 * A report from a test request counts nothing: a storefront check drives "Reject all" across pages, and its one
 * browser would otherwise raise flags and shares by itself; its names still reach the inbox, which is the caller's
 * part. Otherwise the report weighs what the browser sample says when it arrives, and on today's UTC day:
 * - the first 50 names, each once, add the weight to their day count of the store view and state, and — when the
 *   path is a pathname — to their count of the page, a name keeping at most {@see SightingPageInterface::MAX_PAGES}
 *   pages;
 * - the first report of a session adds the weight to the store view's count of reporting sessions, whatever its
 *   names were.
 *
 * Only names the inbox holds as waiting are counted, which the statements themselves decide. A failure is logged
 * with the exception's class, code and place only — never its message, which could quote a reported name.
 */
class SightingCounter implements SightingCounterInterface
{
    private const DAY_FORMAT = 'Y-m-d';

    /**
     * @param ConsentActivityInterface $activity
     * @param BrowserReportSettingsInterface $settings
     * @param SampleWeight $weights
     * @param NameRules $nameRules
     * @param SightingCountsInterface $counts
     * @param ClockInterface $clock
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ConsentActivityInterface $activity,
        private readonly BrowserReportSettingsInterface $settings,
        private readonly SampleWeight $weights,
        private readonly NameRules $nameRules,
        private readonly SightingCountsInterface $counts,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function count(
        int $storeId,
        array $names,
        StorageKind $kind,
        string $path,
        ObservationState $state,
        bool $first
    ): void {
        try {
            $this->record($storeId, $names, $kind, $path, $state, $first);
        } catch (\Throwable $e) {
            $this->logger->error(
                'A report of observed storage names could not be counted.',
                ['exception_class' => $e::class, 'code' => $e->getCode(), 'at' => $e->getFile() . ':' . $e->getLine()]
            );
        }
    }

    /**
     * Count the report, unless it comes from a test request
     *
     * @param int $storeId
     * @param list<string> $names
     * @param StorageKind $kind
     * @param string $path
     * @param ObservationState $state
     * @param bool $first
     * @return void
     */
    private function record(
        int $storeId,
        array $names,
        StorageKind $kind,
        string $path,
        ObservationState $state,
        bool $first
    ): void {
        if ($this->activity->isTestRequest()) {
            return;
        }

        $weight = $this->weights->weight($this->settings->getSample());
        $day = gmdate(self::DAY_FORMAT, $this->clock->now()->getTimestamp());
        $counted = array_values(array_unique(array_slice($names, 0, ObservationReportInterface::MAX_NAMES)));
        if ($counted !== []) {
            $this->counts->addDays($kind, $counted, $day, $storeId, $state, $weight);
            $page = $this->nameRules->path($path);
            if ($page !== '') {
                $this->counts->addPages($kind, $counted, $page, $day, $weight, SightingPageInterface::MAX_PAGES);
            }
        }
        if ($first) {
            $this->counts->addReport($day, $storeId, $weight);
        }
    }
}
