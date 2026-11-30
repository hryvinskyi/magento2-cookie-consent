<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status\Fact;

use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\RevisionDateInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactFactoryInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactProviderInterface;
use Hryvinskyi\CookieConsent\Model\Status\BannerLivenessInterface;
use Hryvinskyi\CookieConsent\Model\Status\DateWordingInterface;

/**
 * The revision in force: "4, since 2 November" while the banner is live, "4, not shown yet" while it is off
 *
 * A live revision whose history holds no date is shown by its number alone.
 */
class RevisionFact implements StatusFactProviderInterface
{
    public const CODE = 'revision';

    /**
     * @param PolicyRevisionInterface $revision
     * @param RevisionDateInterface $revisionDate
     * @param BannerLivenessInterface $liveness
     * @param DateWordingInterface $dates
     * @param StatusFactFactoryInterface $facts
     */
    public function __construct(
        private readonly PolicyRevisionInterface $revision,
        private readonly RevisionDateInterface $revisionDate,
        private readonly BannerLivenessInterface $liveness,
        private readonly DateWordingInterface $dates,
        private readonly StatusFactFactoryInterface $facts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function facts(?int $storeId): array
    {
        $revision = $this->revision->current();
        $raisedAt = $this->revisionDate->raisedAt($revision);
        $value = match (true) {
            !$this->liveness->isLive($storeId) => (string) __('%1, not shown yet', $revision),
            $raisedAt === null => (string) $revision,
            default => (string) __('%1, since %2', $revision, $this->dates->day($raisedAt->getTimestamp())),
        };

        return [$this->facts->create(self::CODE, (string) __('Revision'), $value)];
    }
}
