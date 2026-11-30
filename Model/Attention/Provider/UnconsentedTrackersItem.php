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
use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;

/**
 * An error while names the declaration does not list were set without consent in the last seven days; nothing while
 * none was
 *
 * A name counts once a visitor's browser reported it before a choice or after a refusal and nobody decided it yet.
 * The inbox serves every store view, so the item is the same whichever store view is asked about. Its action opens
 * the Observed page filtered to those names.
 */
class UnconsentedTrackersItem implements AttentionItemProviderInterface
{
    public const CODE = 'unconsented_trackers';
    public const ROUTE = 'hryvinskyi_cookieconsent/observed/index';
    public const FLAGGED_PARAM = 'flagged';

    /** The days, today included, the names are looked for over: the days the Observed page counts */
    public const DAYS = 7;

    private const SORT_ORDER = 10;

    /**
     * @param ObservationFlagsInterface $flags
     * @param AttentionItemFactoryInterface $items
     */
    public function __construct(
        private readonly ObservationFlagsInterface $flags,
        private readonly AttentionItemFactoryInterface $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function items(?int $storeId): array
    {
        $count = array_sum(array_map(
            static fn (FlaggedHostInterface $host): int => count($host->getNames()),
            $this->flags->flaggedWaiting(self::DAYS)
        ));
        if ($count === 0) {
            return [];
        }
        $title = $count === 1
            ? __('1 tracker is set without consent')
            : __('%1 trackers are set without consent', $count);

        return [$this->items->create(
            self::CODE,
            AttentionSeverity::Error,
            (string) $title,
            (string) __('Seen in the last 7 days and not in the declaration.'),
            (string) __('Open Observed'),
            self::ROUTE,
            [self::FLAGGED_PARAM => '1'],
            self::SORT_ORDER
        )];
    }
}
