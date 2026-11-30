<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Area\RequestAreas;
use Hryvinskyi\CookieConsent\Model\Suggestion\Area\RunAreaInterface;

/**
 * The advising run: where it may run, one at a time, and what it does however it ends
 *
 * The area and the open transaction are checked before the lock is asked for, so a call from the wrong place
 * fails the same way whether or not another run is busy. Once the lock is held, the lock is released and the
 * announced policy changes are flushed however the pass ends: the trackers the pass declared announced a change
 * each, and the flush cleans the caches and stores the snapshots once for the whole run.
 */
class ObservationAdvising implements ObservationAdvisingInterface
{
    /**
     * @param RunAreaInterface $area
     * @param SuggestionStoreInterface $store
     * @param RunLockInterface $lock
     * @param AdvisingPassInterface $pass
     * @param PolicyChangeInterface $policyChange
     * @param AdvisingReportFactoryInterface $reports
     * @param SuggestionSettingsInterface $settings
     * @param RequestAreas $requestAreas
     */
    public function __construct(
        private readonly RunAreaInterface $area,
        private readonly SuggestionStoreInterface $store,
        private readonly RunLockInterface $lock,
        private readonly AdvisingPassInterface $pass,
        private readonly PolicyChangeInterface $policyChange,
        private readonly AdvisingReportFactoryInterface $reports,
        private readonly SuggestionSettingsInterface $settings,
        private readonly RequestAreas $requestAreas
    ) {
    }

    /**
     * @inheritDoc
     */
    public function adviseWaiting(int $limit, int $seconds): AdvisingReportInterface
    {
        return $this->run($limit, $seconds, null);
    }

    /**
     * @inheritDoc
     */
    public function adviseOne(int $observationId): AdvisingReportInterface
    {
        return $this->run(1, $this->settings->getRunSeconds(), $observationId);
    }

    /**
     * Run the pass under the lock, once the place it is called from allows it
     *
     * @param int $limit
     * @param int $seconds
     * @param int|null $observationId
     * @return AdvisingReportInterface
     * @throws \LogicException
     */
    private function run(int $limit, int $seconds, ?int $observationId): AdvisingReportInterface
    {
        $area = $this->area->code();
        if ($this->requestAreas->isRequest($area)) {
            throw new \LogicException(
                'Observation advisors are never asked, and no tracker is declared, in a storefront or web API'
                    . ' request; this one is "'
                    . $area . '". Run the advising from cron, the command line or an admin action, outside any'
                    . ' emulation of the storefront.'
            );
        }
        if ($this->store->inTransaction()) {
            throw new \LogicException(
                'Observation advisors are never asked inside a database transaction; commit or roll it back first.'
            );
        }

        if (!$this->lock->acquire()) {
            return $this->reports->create(0, 0, AdvisingReportInterface::STOPPED_BUSY);
        }
        try {
            return $this->pass->run($limit, $seconds, $observationId);
        } finally {
            try {
                $this->lock->release();
            } finally {
                $this->policyChange->flush();
            }
        }
    }
}
