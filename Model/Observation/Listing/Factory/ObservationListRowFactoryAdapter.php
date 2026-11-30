<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowFactoryInterface;

/**
 * Delegates to the generated factory of the inbox row contract
 *
 * A value that is absent is left out of the arguments rather than passed as null: the compiled container would read
 * the null as "not given" and inject an instance of the type, or refuse a scalar it cannot inject.
 */
class ObservationListRowFactoryAdapter implements ObservationListRowFactoryInterface
{
    /**
     * @param ObservationListRowInterfaceFactory $generated
     */
    public function __construct(private readonly ObservationListRowInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        ObservationInterface $observation,
        ObservationState $flag,
        int $sightings,
        float $share,
        ShareBasis $shareBasis,
        array $pages,
        array $storeIds,
        bool $otherSuggestions,
        string $decidedBy,
        string $trackerPattern,
        string $trackerCategoryCode,
        string $trackerProvider,
        bool $trackerReviewed,
        string $automaticAdvisor,
        ?int $decidedAt,
        ?float $automaticConfidence,
        ?SuggestionInterface $catalogueSuggestion
    ): ObservationListRowInterface {
        $data = [
            'observation' => $observation,
            'flag' => $flag,
            'sightings' => $sightings,
            'share' => $share,
            'shareBasis' => $shareBasis,
            'pages' => $pages,
            'storeIds' => $storeIds,
            'otherSuggestions' => $otherSuggestions,
            'decidedBy' => $decidedBy,
            'trackerPattern' => $trackerPattern,
            'trackerCategoryCode' => $trackerCategoryCode,
            'trackerProvider' => $trackerProvider,
            'trackerReviewed' => $trackerReviewed,
            'automaticAdvisor' => $automaticAdvisor,
        ];
        if ($decidedAt !== null) {
            $data['decidedAt'] = $decidedAt;
        }
        if ($automaticConfidence !== null) {
            $data['automaticConfidence'] = $automaticConfidence;
        }
        if ($catalogueSuggestion !== null) {
            $data['catalogueSuggestion'] = $catalogueSuggestion;
        }

        return $this->generated->create($data);
    }
}
