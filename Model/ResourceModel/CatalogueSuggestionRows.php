<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation as ObservationResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Suggestion as SuggestionResource;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\CatalogueSuggestionRowsInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the catalogue's stored suggestions for waiting observed names, in one query
 *
 * Only a suggestion the catalogue of known trackers made — the advisor that declares trackers with the catalogue's
 * origin — and only one that holds a proposal counts. The observations are read in id order, so the oldest
 * observation of a name gives its suggestion.
 */
class CatalogueSuggestionRows implements CatalogueSuggestionRowsInterface
{
    private const OBSERVATION = 'observation';
    private const SUGGESTION = 'suggestion';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function forNames(array $names): array
    {
        if ($names === []) {
            return [];
        }
        $connection = $this->resource->getConnection();
        $observation = self::OBSERVATION . '.';
        $suggestion = self::SUGGESTION . '.';
        $select = $connection->select()
            ->from(
                [self::OBSERVATION => $this->resource->getTableName(ObservationResource::TABLE)],
                ['name' => ObservationResource::NAME]
            )
            ->join(
                [self::SUGGESTION => $this->resource->getTableName(SuggestionResource::TABLE)],
                $suggestion . SuggestionResource::OBSERVATION_ID . ' = ' . $observation . ObservationResource::ID,
                [
                    'provider' => SuggestionResource::PROVIDER,
                    'category' => SuggestionResource::CATEGORY_CODE,
                ]
            )
            ->where($observation . ObservationResource::NAME . ' IN (?)', $names)
            ->where($observation . ObservationResource::STATUS . ' = ?', ObservationStatus::Waiting->value)
            ->where($suggestion . SuggestionResource::ADVISOR . ' = ?', TrackerInterface::ORIGIN_CATALOG)
            ->where($suggestion . SuggestionResource::HAS_SUGGESTION . ' = ?', 1)
            ->order($observation . ObservationResource::ID . ' ASC');

        $suggestions = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row) || !is_string($row['name'] ?? null) || isset($suggestions[$row['name']])) {
                continue;
            }
            $suggestions[$row['name']] = [
                'provider' => is_string($row['provider'] ?? null) ? $row['provider'] : '',
                'category' => is_string($row['category'] ?? null) ? $row['category'] : '',
            ];
        }

        return $suggestions;
    }
}
