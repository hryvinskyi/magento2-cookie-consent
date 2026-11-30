<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Detail\Factory;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Record\Detail\RecordDetailFactoryInterface;

/**
 * Delegates to the generated factories of the record detail's contracts
 *
 * An absent time is left out of the arguments rather than passed as null, so the detail's own defaults apply
 * whichever object manager builds it.
 */
class RecordDetailFactoryAdapter implements RecordDetailFactoryInterface
{
    /**
     * @param RecordDetailInterfaceFactory $details
     * @param RecordCategoryStateInterfaceFactory $categories
     * @param ShownBannerInterfaceFactory $shown
     */
    public function __construct(
        private readonly RecordDetailInterfaceFactory $details,
        private readonly RecordCategoryStateInterfaceFactory $categories,
        private readonly ShownBannerInterfaceFactory $shown
    ) {
    }

    /**
     * @inheritDoc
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
    ): RecordDetailInterface {
        $data = [
            'record' => $record,
            'snapshot' => $snapshot,
            'categories' => $categories,
            'askAgain' => $askAgain,
            'deletedAt' => $deletedAt,
            'shown' => $shown,
            'history' => $history,
        ];
        if ($revisionRaisedAt !== null) {
            $data['revisionRaisedAt'] = $revisionRaisedAt;
        }
        if ($askAgainAt !== null) {
            $data['askAgainAt'] = $askAgainAt;
        }

        return $this->details->create($data);
    }

    /**
     * @inheritDoc
     */
    public function category(
        string $code,
        string $name,
        string $description,
        bool $essential,
        bool $allowed
    ): RecordCategoryStateInterface {
        return $this->categories->create([
            'code' => $code,
            'name' => $name,
            'description' => $description,
            'essential' => $essential,
            'allowed' => $allowed,
        ]);
    }

    /**
     * @inheritDoc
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
    ): ShownBannerInterface {
        return $this->shown->create([
            'wording' => $wording,
            'signalNotice' => $signalNotice,
            'title' => $title,
            'message' => $message,
            'buttonLabels' => $buttonLabels,
            'declaration' => $declaration,
            'trackerCount' => $trackerCount,
            'categoryCount' => $categoryCount,
        ]);
    }
}
