<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The stored suggestions, read
 *
 * Only the advising run stores one. Each read goes to the tables and builds the suggestions again through the
 * suggestion factory, so what is read obeys the same rules as what was stored; a row that no longer passes them (a
 * value only a hand edit could store) reads as absent.
 *
 * @api
 */
interface SuggestionRepositoryInterface
{
    /**
     * Every suggestion stored for the observation, best first
     *
     * The catalogue's first, then by confidence, highest first, then by the advisor's code.
     *
     * @param int $observationId
     * @return list<SuggestionInterface> empty when the observation has none or does not exist
     */
    public function forObservation(int $observationId): array;

    /**
     * The suggestion one advisor stored for the observation
     *
     * @param int $observationId
     * @param string $advisor the advisor's code
     * @return SuggestionInterface
     * @throws NoSuchEntityException
     */
    public function get(int $observationId, string $advisor): SuggestionInterface;
}
