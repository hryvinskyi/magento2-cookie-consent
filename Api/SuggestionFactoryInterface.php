<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionReason;

/**
 * Creates suggestions: the only way an advisor makes one
 *
 * No advisor is trusted to have checked what it proposes. What a suggestion may not hold is refused here, when it
 * is created, with the first reason that applies (see the reason enum for the order). A refused text is refused as
 * it is given, never trimmed, cut or stripped into something else: an advisor that wants its text kept makes it
 * fit first.
 *
 * @api
 */
interface SuggestionFactoryInterface
{
    /**
     * A suggestion for the observation
     *
     * @param ObservationInterface $observation the observation the advisor was asked about
     * @param string $advisor the advisor's code, in the category-code grammar
     * @param string $categoryCode the proposed category, in the category-code grammar
     * @param string $pattern in the tracker-pattern grammar, and matching the observed name
     * @param float $confidence from 0 to 1, finite
     * @param bool $estimated whether the confidence is the advisor's own estimate rather than knowledge
     * @param string $provider at most 100 characters; no `<`, `>` or control character
     * @param string $providerUrl empty, or an absolute https address of at most 1024 characters
     * @param string $purpose at most 1000 characters; no `<`, `>` or control character but the line feed
     * @param string $retention at most 100 characters; no `<`, `>` or control character
     * @return SuggestionInterface
     * @throws InvalidSuggestionException
     * @see InvalidSuggestionReason
     */
    public function create(
        ObservationInterface $observation,
        string $advisor,
        string $categoryCode,
        string $pattern,
        float $confidence,
        bool $estimated,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): SuggestionInterface;
}
