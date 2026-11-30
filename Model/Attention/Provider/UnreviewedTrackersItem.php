<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention\Provider;

use Hryvinskyi\CookieConsent\Api\AttentionItemFactoryInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemProviderInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Model\Attention\UnreviewedTrackerCountInterface;

/**
 * A warning while trackers declared without a person wait for one to review them; nothing while none does
 *
 * The declaration serves every store view, so the item is the same whichever store view is asked about. Its action
 * opens the Observed page on its tab of what was added to the declaration.
 */
class UnreviewedTrackersItem implements AttentionItemProviderInterface
{
    public const CODE = 'unreviewed_trackers';
    public const ROUTE = 'hryvinskyi_cookieconsent/observed/index';
    public const TAB = 'declared';

    private const SORT_ORDER = 20;

    /**
     * @param UnreviewedTrackerCountInterface $unreviewed
     * @param AttentionItemFactoryInterface $items
     */
    public function __construct(
        private readonly UnreviewedTrackerCountInterface $unreviewed,
        private readonly AttentionItemFactoryInterface $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function items(?int $storeId): array
    {
        $count = $this->unreviewed->count();
        if ($count === 0) {
            return [];
        }
        $title = $count === 1
            ? __('1 tracker was added automatically and is not reviewed')
            : __('%1 trackers were added automatically and are not reviewed', $count);

        return [$this->items->create(
            self::CODE,
            AttentionSeverity::Warning,
            (string) $title,
            (string) __('Check what each one does and which category it belongs to.'),
            (string) __('Open Observed'),
            self::ROUTE,
            ['tab' => self::TAB],
            self::SORT_ORDER
        )];
    }
}
