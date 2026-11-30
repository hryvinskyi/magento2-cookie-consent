<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention\Provider;

use Hryvinskyi\AdminSetupWizard\Api\WizardUrlsInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemFactoryInterface;
use Hryvinskyi\CookieConsent\Api\AttentionItemProviderInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Model\Status\CheckRecencyInterface;
use Psr\Clock\ClockInterface;

/**
 * Asks for the storefront check when its last word is stale or bad
 *
 * - The last run failed: a warning, however recent.
 * - It passed 7 or more whole days ago: a note that it last ran that long ago.
 * - It passed less than 7 days ago: nothing.
 * - It never finished: a note that it has not run, so the empty list can say the last check passed.
 *
 * The action opens the consent setup wizard, whose Check step runs it.
 */
class StorefrontCheckItem implements AttentionItemProviderInterface
{
    public const CODE = 'storefront_check';
    public const ROUTE = WizardUrlsInterface::ROUTE . 'index';
    public const WIZARD_ID = 'cookie_consent';

    /** Whole days after which a passed check is worth running again */
    public const STALE_AFTER_DAYS = 7;

    private const DAY = 86400;
    private const SORT_ORDER = 40;

    /**
     * @param CheckRecencyInterface $recency
     * @param ClockInterface $clock
     * @param AttentionItemFactoryInterface $items
     */
    public function __construct(
        private readonly CheckRecencyInterface $recency,
        private readonly ClockInterface $clock,
        private readonly AttentionItemFactoryInterface $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function items(?int $storeId): array
    {
        $newest = $this->recency->newest($storeId);
        if ($newest === null) {
            return [$this->item(
                AttentionSeverity::Info,
                (string) __('The storefront check has not run yet'),
                (string) __('It shows whether the banner, the blocking and the records work on the storefront.')
            )];
        }
        if (!$newest['passed']) {
            return [$this->item(
                AttentionSeverity::Warning,
                (string) __('The last storefront check found problems'),
                (string) __('Run it again to see what failed and how to fix it.')
            )];
        }
        $days = intdiv(max(0, $this->clock->now()->getTimestamp() - $newest['finishedAt']), self::DAY);
        if ($days < self::STALE_AFTER_DAYS) {
            return [];
        }

        return [$this->item(
            AttentionSeverity::Info,
            (string) __('The storefront check last ran %1 days ago', $days),
            (string) __('Run it after theme or extension updates.')
        )];
    }

    /**
     * The item, leading to the setup wizard
     *
     * @param AttentionSeverity $severity
     * @param string $title
     * @param string $detail
     * @return AttentionItemInterface
     */
    private function item(AttentionSeverity $severity, string $title, string $detail): AttentionItemInterface
    {
        return $this->items->create(
            self::CODE,
            $severity,
            $title,
            $detail,
            (string) __('Run the check'),
            self::ROUTE,
            [WizardUrlsInterface::WIZARD_PARAM => self::WIZARD_ID],
            self::SORT_ORDER
        );
    }
}
