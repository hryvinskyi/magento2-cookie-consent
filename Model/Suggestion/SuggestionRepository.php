<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The stored suggestions, rebuilt through the suggestion factory against their observation as it is now
 *
 * Two queries a read: the observation and its suggestion rows. A row the factory refuses reads as absent.
 *
 * @phpstan-import-type SuggestionRow from SuggestionRowsInterface
 */
class SuggestionRepository implements SuggestionRepositoryInterface
{
    /**
     * @param SuggestionRowsInterface $rows
     * @param ObservationRepositoryInterface $observations
     * @param SuggestionFactoryInterface $suggestions
     */
    public function __construct(
        private readonly SuggestionRowsInterface $rows,
        private readonly ObservationRepositoryInterface $observations,
        private readonly SuggestionFactoryInterface $suggestions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forObservation(int $observationId): array
    {
        try {
            $observation = $this->observations->getById($observationId);
        } catch (NoSuchEntityException) {
            return [];
        }

        $suggestions = [];
        foreach ($this->rows->suggestions($observationId) as $row) {
            $suggestion = $this->suggestion($observation, $row);
            if ($suggestion !== null) {
                $suggestions[] = $suggestion;
            }
        }
        usort($suggestions, $this->better(...));

        return $suggestions;
    }

    /**
     * @inheritDoc
     */
    public function get(int $observationId, string $advisor): SuggestionInterface
    {
        foreach ($this->forObservation($observationId) as $suggestion) {
            if ($suggestion->getAdvisor() === $advisor) {
                return $suggestion;
            }
        }

        throw new NoSuchEntityException(
            __('The observation with ID "%1" has no suggestion of the advisor "%2".', $observationId, $advisor)
        );
    }

    /**
     * The suggestion a row holds; null when the factory refuses it
     *
     * @param ObservationInterface $observation
     * @param SuggestionRow $row
     * @return SuggestionInterface|null
     */
    private function suggestion(ObservationInterface $observation, array $row): ?SuggestionInterface
    {
        try {
            return $this->suggestions->create(
                $observation,
                $row['advisor'],
                $row['category_code'],
                $row['pattern'],
                $row['confidence'],
                $row['is_estimated'],
                $row['provider'],
                $row['provider_url'],
                $row['purpose'],
                $row['retention']
            );
        } catch (InvalidSuggestionException) {
            return null;
        }
    }

    /**
     * Orders the catalogue's suggestion first, then the higher confidence, then the advisor's code
     *
     * @param SuggestionInterface $one
     * @param SuggestionInterface $other
     * @return int
     */
    private function better(SuggestionInterface $one, SuggestionInterface $other): int
    {
        return [$other->getAdvisor() === TrackerInterface::ORIGIN_CATALOG, $other->getConfidence(), $one->getAdvisor()]
            <=> [$one->getAdvisor() === TrackerInterface::ORIGIN_CATALOG, $one->getConfidence(), $other->getAdvisor()];
    }
}
