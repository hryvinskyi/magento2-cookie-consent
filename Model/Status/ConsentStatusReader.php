<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface as ConsentStatusDataInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\RevisionDateInterface;
use Hryvinskyi\CookieConsent\Api\SetupProgressInterface;

/**
 * Puts the status together: the banner's switch per store view, the setup's progress, the revision and its date, and
 * the facts of every provider
 */
class ConsentStatusReader implements ConsentStatusInterface
{
    /**
     * @param BannerLivenessInterface $liveness
     * @param SetupProgressInterface $setup
     * @param PolicyRevisionInterface $revision
     * @param RevisionDateInterface $revisionDate
     * @param StatusFacts $facts
     * @param ConsentStatusFactoryInterface $statuses
     */
    public function __construct(
        private readonly BannerLivenessInterface $liveness,
        private readonly SetupProgressInterface $setup,
        private readonly PolicyRevisionInterface $revision,
        private readonly RevisionDateInterface $revisionDate,
        private readonly StatusFacts $facts,
        private readonly ConsentStatusFactoryInterface $statuses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(?int $storeId = null): ConsentStatusDataInterface
    {
        $live = $this->liveness->isLive($storeId);
        $revision = $this->revision->current();

        return $this->statuses->create(
            $live,
            $this->liveness->liveStoreViews($storeId),
            $live || $this->setup->isSetUp(),
            $revision,
            $this->facts->forStore($storeId),
            $this->liveness->switchedOnAt($storeId),
            $this->setup->getSetupFinishedAt(),
            $this->revisionDate->raisedAt($revision)?->getTimestamp()
        );
    }
}
