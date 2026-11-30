<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status\Fact;

use Hryvinskyi\CookieConsent\Api\StatusFactFactoryInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactProviderInterface;
use Hryvinskyi\CookieConsent\Model\Status\CheckRecencyInterface;
use Magento\Framework\Phrase;
use Psr\Clock\ClockInterface;

/**
 * How the last storefront check went and how long ago: "Passed 12 days ago", "Failed today", "Not run yet"
 *
 * Days are whole days since the run finished, counted from now: under a day is today, under two is yesterday.
 */
class StorefrontCheckFact implements StatusFactProviderInterface
{
    public const CODE = 'storefront_check';

    private const DAY = 86400;

    /**
     * @param CheckRecencyInterface $recency
     * @param ClockInterface $clock
     * @param StatusFactFactoryInterface $facts
     */
    public function __construct(
        private readonly CheckRecencyInterface $recency,
        private readonly ClockInterface $clock,
        private readonly StatusFactFactoryInterface $facts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function facts(?int $storeId): array
    {
        $newest = $this->recency->newest($storeId);
        $value = $newest === null
            ? __('Not run yet')
            : $this->outcome(
                $newest['passed'],
                intdiv(max(0, $this->clock->now()->getTimestamp() - $newest['finishedAt']), self::DAY)
            );

        return [$this->facts->create(self::CODE, (string) __('Storefront check'), (string) $value)];
    }

    /**
     * The run's outcome and age, worded
     *
     * @param bool $passed
     * @param int $days
     * @return Phrase
     */
    private function outcome(bool $passed, int $days): Phrase
    {
        if (!$passed) {
            return match (min($days, 2)) {
                0 => __('Failed today'),
                1 => __('Failed yesterday'),
                default => __('Failed %1 days ago', $days),
            };
        }

        return match (min($days, 2)) {
            0 => __('Passed today'),
            1 => __('Passed yesterday'),
            default => __('Passed %1 days ago', $days),
        };
    }
}
