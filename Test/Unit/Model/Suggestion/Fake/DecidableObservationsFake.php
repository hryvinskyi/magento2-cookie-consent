<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Suggestion\DecidableObservationsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueObservationsInterface;

/**
 * Picks the observations that could be declared from the inbox fake and the suggestion table fake, in the query's
 * order
 */
class DecidableObservationsFake implements DecidableObservationsInterface
{
    /**
     * Every page asked for: the minimum of days, the excluded ids and the limit
     *
     * @var list<array{minDays: int, excluded: list<int>, limit: int}>
     */
    public array $pages = [];

    public function __construct(
        private readonly Observations $observations,
        private readonly SuggestionTableFake $table
    ) {
    }

    public function page(int $minDays, array $excluded, int $limit): array
    {
        $this->pages[] = ['minDays' => $minDays, 'excluded' => $excluded, 'limit' => $limit];

        $decidable = array_filter(
            $this->observations->byId,
            fn (ObservationInterface $observation): bool => $observation->getStatus() === ObservationStatus::Waiting
                && !$observation->isAutoBarred()
                && $observation->getDaysSeen() >= $minDays
                && !in_array($observation->getId(), $excluded, true)
                && $this->table->suggestions($observation->getId()) !== []
        );
        usort(
            $decidable,
            static fn (ObservationInterface $one, ObservationInterface $other): int => [
                $one->getEvidence() === Evidence::Server ? 0 : 1,
                -$one->getDaysSeen(),
                $one->getId(),
            ] <=> [
                $other->getEvidence() === Evidence::Server ? 0 : 1,
                -$other->getDaysSeen(),
                $other->getId(),
            ]
        );

        return array_map(
            static fn (ObservationInterface $observation): int => $observation->getId(),
            array_slice($decidable, 0, min($limit, DueObservationsInterface::MAX_PAGE))
        );
    }
}
