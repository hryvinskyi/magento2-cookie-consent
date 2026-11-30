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
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Model\Status\DateWordingInterface;

/**
 * A warning while trackers were declared after the revision visitors last agreed to; nothing while none was
 *
 * Visitors who chose before the first of the additions have not been asked about them, and asking everyone again is
 * a click on the Declaration page, filtered to what changed. Edits and removals alone are listed on that page, not
 * here. The declaration serves every store view, so the item is the same whichever store view is asked about.
 */
class TrackersChangedItem implements AttentionItemProviderInterface
{
    public const CODE = 'trackers_added';
    public const ROUTE = 'hryvinskyi_cookieconsent/declaration/index';
    public const FILTER = 'changed';

    private const SORT_ORDER = 25;

    /**
     * @param DeclarationChangesInterface $changes
     * @param DateWordingInterface $dates
     * @param AttentionItemFactoryInterface $items
     */
    public function __construct(
        private readonly DeclarationChangesInterface $changes,
        private readonly DateWordingInterface $dates,
        private readonly AttentionItemFactoryInterface $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function items(?int $storeId): array
    {
        $changes = $this->changes->sinceCurrentRevision();
        $added = $changes->count(TrackerChangeKind::Added);
        if ($added === 0) {
            return [];
        }
        $first = null;
        foreach ($changes->getChanges() as $change) {
            if ($change->getChange() === TrackerChangeKind::Added) {
                $first = $change->getChangedAt();
                break;
            }
        }
        $revision = $changes->getRevision();
        $title = $added === 1
            ? __('1 tracker was added after revision %1', $revision)
            : __('%1 trackers were added after revision %2', $added, $revision);

        return [$this->items->create(
            self::CODE,
            AttentionSeverity::Warning,
            (string) $title,
            $first === null
                ? ''
                : (string) __(
                    'Visitors who chose before %1 have not been asked about them.',
                    $this->dates->day($first->getTimestamp())
                ),
            (string) __('Ask everyone again'),
            self::ROUTE,
            ['filter' => self::FILTER],
            self::SORT_ORDER
        )];
    }
}
