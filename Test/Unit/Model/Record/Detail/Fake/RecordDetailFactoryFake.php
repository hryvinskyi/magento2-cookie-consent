<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;
use Hryvinskyi\CookieConsent\Model\Record\Detail\DescribedRecord;
use Hryvinskyi\CookieConsent\Model\Record\Detail\RecordCategoryState;
use Hryvinskyi\CookieConsent\Model\Record\Detail\RecordDetailFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Detail\ShownBanner;

/**
 * Builds the real detail and its parts, as the container's factories would
 */
class RecordDetailFactoryFake implements RecordDetailFactoryInterface
{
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
    ): RecordDetailInterface {
        return new DescribedRecord(
            $record,
            $snapshot,
            $categories,
            $askAgain,
            $deletedAt,
            $shown,
            $history,
            $revisionRaisedAt,
            $askAgainAt
        );
    }

    public function category(
        string $code,
        string $name,
        string $description,
        bool $essential,
        bool $allowed
    ): RecordCategoryStateInterface {
        return new RecordCategoryState($code, $name, $description, $essential, $allowed);
    }

    public function shown(
        bool $wording,
        bool $signalNotice,
        string $title,
        string $message,
        array $buttonLabels,
        bool $declaration,
        int $trackerCount,
        int $categoryCount
    ): ShownBannerInterface {
        return new ShownBanner(
            $wording,
            $signalNotice,
            $title,
            $message,
            $buttonLabels,
            $declaration,
            $trackerCount,
            $categoryCount
        );
    }
}
