<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A tracker an advisor proposes for one observation: which category, which pattern, who sets it, what it is for
 *
 * Immutable and valid by construction (see the suggestion factory, the only way to make one): the advisor and the
 * category are codes in the category-code grammar, the pattern is in the tracker-pattern grammar and matches the
 * observed name, the confidence lies from 0 to 1, the texts fit their limits and hold no markup and no control
 * character, the link is empty or an absolute https address.
 *
 * Every field is data an advisor produced, whoever the advisor is: shown escaped, never executed, never read as an
 * instruction. A suggestion never changes what a visitor is asked; it is a proposal until it becomes a tracker.
 *
 * @api
 */
interface SuggestionInterface
{
    /**
     * The id of the observation the suggestion is for
     *
     * @return int
     */
    public function getObservationId(): int;

    /**
     * The code of the advisor that proposed it, in the category-code grammar
     *
     * A tracker declared from the suggestion carries this code as its origin; the catalogue's is
     * TrackerInterface::ORIGIN_CATALOG.
     *
     * @return string
     */
    public function getAdvisor(): string;

    /**
     * The code of the proposed category, in the category-code grammar; whether such a category exists is not checked
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * The proposed name pattern, in the tracker-pattern grammar; it matches the observed name
     *
     * @return string
     */
    public function getPattern(): string;

    /**
     * Who sets the tracker, as a name of at most 100 characters; empty when the advisor does not say
     *
     * TrackerInterface::PROVIDER_STORE when the store sets it.
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * The address of that provider's privacy page: empty, or an absolute https address of at most 1024 characters
     *
     * @return string
     */
    public function getProviderUrl(): string;

    /**
     * What the tracker is for, at most 1000 characters, line feeds allowed; empty when the advisor does not say
     *
     * A catalogue's suggestion holds the catalogue's untranslated source phrase.
     *
     * @return string
     */
    public function getPurpose(): string;

    /**
     * How long the tracker is kept, at most 100 characters; empty when the advisor does not say
     *
     * A catalogue's suggestion holds the catalogue's untranslated source phrase.
     *
     * @return string
     */
    public function getRetention(): string;

    /**
     * How sure the advisor is, from 0 to 1
     *
     * @return float
     */
    public function getConfidence(): float;

    /**
     * Whether the confidence is the advisor's own estimate rather than knowledge
     *
     * A catalogue knows; an advisor that asks a model estimates.
     *
     * @return bool
     */
    public function isEstimated(): bool;
}
