<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Verdict;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDeclarerInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;

/**
 * Declares the chosen suggestion without a person; a skip leaves the observation waiting and counts for nothing
 */
class DeclareVerdictAction implements VerdictActionInterface
{
    /**
     * @param SuggestionDeclarerInterface $declarer
     */
    public function __construct(private readonly SuggestionDeclarerInterface $declarer)
    {
    }

    /**
     * @inheritDoc
     */
    public function act(ObservationInterface $observation, SuggestionVerdict $verdict, PolicyFacts $facts): bool
    {
        $suggestion = $verdict->getSuggestion()
            ?? throw new \LogicException('Only a verdict that declares a suggestion can be declared.');
        if ($this->declarer->declareAutomatically($observation, $suggestion, $facts->getDay()) === null) {
            return false;
        }
        $facts->recordDeclaration();

        return true;
    }
}
