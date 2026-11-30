<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Verdict;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNamesInterface;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;

/**
 * Removes an observation a declared tracker already matches, if it is still waiting; its suggestions go with it
 */
class CloseVerdictAction implements VerdictActionInterface
{
    /**
     * @param StatusRowsInterface $rows
     * @param KnownNamesInterface $knownNames
     */
    public function __construct(
        private readonly StatusRowsInterface $rows,
        private readonly KnownNamesInterface $knownNames
    ) {
    }

    /**
     * @inheritDoc
     */
    public function act(ObservationInterface $observation, SuggestionVerdict $verdict, PolicyFacts $facts): bool
    {
        if ($this->rows->deleteWaiting($observation->getId())) {
            $this->knownNames->forget();
        }

        return false;
    }
}
