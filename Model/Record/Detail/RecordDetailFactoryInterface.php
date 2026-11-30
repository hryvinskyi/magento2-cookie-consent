<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Detail;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;

/**
 * Creates a record's detail and its parts, one object per method
 */
interface RecordDetailFactoryInterface
{
    /**
     * A record's detail
     *
     * @param ConsentRecordInterface $record
     * @param bool $snapshot whether the record's snapshot reads back as a policy
     * @param list<RecordCategoryStateInterface> $categories
     * @param int|null $revisionRaisedAt unix seconds
     * @param AskAgain $askAgain
     * @param int|null $askAgainAt unix seconds; only for `At`
     * @param int $deletedAt unix seconds
     * @param ShownBannerInterface $shown
     * @param list<ConsentRecordInterface> $history oldest first
     * @return RecordDetailInterface
     */
    public function detail(
        ConsentRecordInterface $record,
        bool $snapshot,
        array $categories,
        ?int $revisionRaisedAt,
        AskAgain $askAgain,
        ?int $askAgainAt,
        int $deletedAt,
        ShownBannerInterface $shown,
        array $history
    ): RecordDetailInterface;

    /**
     * A category of the record's snapshot
     *
     * @param string $code
     * @param string $name
     * @param string $description
     * @param bool $essential
     * @param bool $allowed whether the record grants it
     * @return RecordCategoryStateInterface
     */
    public function category(
        string $code,
        string $name,
        string $description,
        bool $essential,
        bool $allowed
    ): RecordCategoryStateInterface;

    /**
     * What the visitor was shown
     *
     * @param bool $wording whether the snapshot holds the banner's wording
     * @param bool $signalNotice whether the notice was shown instead of a banner
     * @param string $title
     * @param string $message
     * @param list<string> $buttonLabels
     * @param bool $declaration whether the snapshot holds the declaration
     * @param int $trackerCount
     * @param int $categoryCount
     * @return ShownBannerInterface
     */
    public function shown(
        bool $wording,
        bool $signalNotice,
        string $title,
        string $message,
        array $buttonLabels,
        bool $declaration,
        int $trackerCount,
        int $categoryCount
    ): ShownBannerInterface;
}
